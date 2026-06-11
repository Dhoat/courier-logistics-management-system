<?php

namespace App\Services;

use App\Repositories\Contracts\BagRepositoryInterface;
use App\Repositories\Contracts\ShipmentRepositoryInterface;
use App\Models\Bag;
use App\Models\BagShipment;
use Illuminate\Support\Facades\DB;
use Exception;

class BagService
{
    protected BagRepositoryInterface $bagRepository;
    protected ShipmentRepositoryInterface $shipmentRepository;
    protected TrackingService $trackingService;

    public function __construct(
        BagRepositoryInterface $bagRepository,
        ShipmentRepositoryInterface $shipmentRepository,
        TrackingService $trackingService
    ) {
        $this->bagRepository = $bagRepository;
        $this->shipmentRepository = $shipmentRepository;
        $this->trackingService = $trackingService;
    }

    /**
     * Creates a new bag.
     *
     * @param array $data
     * @return Bag
     */
    public function createBag(array $data): Bag
    {
        return DB::transaction(function () use ($data) {
            return $this->bagRepository->create($data);
        });
    }

    /**
     * Adds shipments to a bag.
     *
     * @param string $bagId
     * @param array $shipmentIds
     * @return bool
     * @throws Exception
     */
    public function addShipmentsToBag(string $bagId, array $shipmentIds): bool
    {
        return DB::transaction(function () use ($bagId, $shipmentIds) {
            $bag = $this->bagRepository->findOrFail($bagId);
            
            // Rule: Cannot add to sealed bags
            if ($bag->status && $bag->status->code === 'SEALED') {
                throw new Exception("Cannot add shipments to a bag that is already sealed.");
            }

            foreach ($shipmentIds as $shipmentId) {
                $shipment = $this->shipmentRepository->findOrFail($shipmentId);

                // Rule: Prevent adding delivered shipments
                if ($shipment->status && $shipment->status->code === 'DELIVERED') {
                    throw new Exception("Cannot add delivered shipment {$shipment->awb_number} to bag.");
                }

                // Rule: Prevent duplicate shipment assignments
                $exists = BagShipment::where('bag_id', $bagId)
                                     ->where('shipment_id', $shipmentId)
                                     ->exists();
                if ($exists) {
                    throw new Exception("Shipment {$shipment->awb_number} is already added to this bag.");
                }

                BagShipment::create([
                    'bag_id' => $bagId,
                    'shipment_id' => $shipmentId,
                ]);
            }
            
            return true;
        });
    }

    /**
     * Removes shipments from a bag.
     *
     * @param string $bagId
     * @param array $shipmentIds
     * @return bool
     * @throws Exception
     */
    public function removeShipmentsFromBag(string $bagId, array $shipmentIds): bool
    {
        return DB::transaction(function () use ($bagId, $shipmentIds) {
            $bag = $this->bagRepository->findOrFail($bagId);
            
            // Rule: Cannot remove from sealed bags
            if ($bag->status && $bag->status->code === 'SEALED') {
                throw new Exception("Cannot remove shipments from a sealed bag.");
            }

            BagShipment::where('bag_id', $bagId)
                       ->whereIn('shipment_id', $shipmentIds)
                       ->delete();
                       
            return true;
        });
    }

    /**
     * Seals a bag.
     *
     * @param string $bagId
     * @param string $statusId
     * @param string $sealNumber
     * @return bool
     */
    public function sealBag(string $bagId, string $statusId, string $sealNumber): bool
    {
        return DB::transaction(function () use ($bagId, $statusId, $sealNumber) {
            return $this->bagRepository->update($bagId, [
                'status_id' => $statusId,
                'seal_number' => $sealNumber
            ]);
        });
    }

    /**
     * Dispatches a bag and updates tracking for all contained shipments.
     *
     * @param string $bagId
     * @param string $statusId
     * @param string|null $updatedBy
     * @return bool
     */
    public function dispatchBag(string $bagId, string $statusId, ?string $updatedBy = null): bool
    {
        return DB::transaction(function () use ($bagId, $statusId, $updatedBy) {
            $this->bagRepository->update($bagId, ['status_id' => $statusId]);
            
            $bag = $this->bagRepository->findOrFail($bagId);

            // Update tracking for all shipments inside the bag
            $bagShipments = tap($bag->bagShipments, function ($shipments) {
                $shipments->load('shipment'); // Eager load
            });

            foreach ($bagShipments as $bagShipment) {
                $this->trackingService->addTrackingUpdate(
                    $bagShipment->shipment_id,
                    $statusId,
                    'Transit',
                    "Bag {$bag->bag_number} Dispatched. Seal: {$bag->seal_number}",
                    $updatedBy
                );
            }

            return true;
        });
    }

    /**
     * Receives a bag and updates tracking for all contained shipments.
     *
     * @param string $bagId
     * @param string $statusId
     * @param string|null $updatedBy
     * @return bool
     */
    public function receiveBag(string $bagId, string $statusId, ?string $updatedBy = null): bool
    {
        return DB::transaction(function () use ($bagId, $statusId, $updatedBy) {
            $this->bagRepository->update($bagId, ['status_id' => $statusId]);
            
            $bag = $this->bagRepository->findOrFail($bagId);

            // Update tracking for all shipments inside the bag
            $bagShipments = tap($bag->bagShipments, function ($shipments) {
                $shipments->load('shipment'); // Eager load
            });

            foreach ($bagShipments as $bagShipment) {
                $this->trackingService->addTrackingUpdate(
                    $bagShipment->shipment_id,
                    $statusId,
                    'Destination',
                    "Bag {$bag->bag_number} Received. Seal: {$bag->seal_number}",
                    $updatedBy
                );
            }

            return true;
        });
    }
}
