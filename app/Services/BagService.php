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
    protected AuditService $auditService;

    public function __construct(
        BagRepositoryInterface $bagRepository,
        ShipmentRepositoryInterface $shipmentRepository,
        TrackingService $trackingService,
        AuditService $auditService
    ) {
        $this->bagRepository = $bagRepository;
        $this->shipmentRepository = $shipmentRepository;
        $this->trackingService = $trackingService;
        $this->auditService = $auditService;
    }

    private function getStatusId(string $code, string $type): string
    {
        return \App\Models\LkpStatus::where('code', $code)->where('type', $type)->firstOrFail()->id;
    }

    private function generateBagNumber(): string
    {
        $sequence = \App\Models\NumberSequence::where('type', 'BAG')->lockForUpdate()->first();
        if (!$sequence) {
            return 'BAG-' . strtoupper(uniqid());
        }

        $currentValue = $sequence->current_value + 1;
        $sequence->current_value = $currentValue;
        $sequence->save();

        $paddedValue = str_pad($currentValue, $sequence->pad_length, '0', STR_PAD_LEFT);
        $prefix = $sequence->prefix ?? '';
        $suffix = $sequence->suffix ?? '';

        return $prefix . $paddedValue . $suffix;
    }

    public function recalculateMetrics(Bag $bag): void
    {
        $shipments = $bag->bagShipments()->with('shipment')->get();
        
        $count = $shipments->count();
        $weight = 0;
        $codAmount = 0;

        foreach ($shipments as $ms) {
            if ($ms->shipment) {
                $weight += (float) $ms->shipment->weight;
                $codAmount += 0; // COD Amount is not available on Shipment model currently
            }
        }

        $bag->update([
            'shipment_count' => $count,
            'total_weight' => $weight,
            'total_cod_amount' => $codAmount,
        ]);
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
            if (empty($data['bag_number'])) {
                $data['bag_number'] = $this->generateBagNumber();
            }
            if (empty($data['status_id'])) {
                $data['status_id'] = $this->getStatusId('OPEN', 'BAG_STATUS');
            }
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
            $bag = Bag::lockForUpdate()->findOrFail($bagId);
            
            if ($bag->status && $bag->status->code !== 'OPEN') {
                throw new Exception("Shipments can only be added when Bag is in OPEN status.");
            }

            $baggedStatusId = $this->getStatusId('BAGGED', 'SHIPMENT_STATUS');

            foreach ($shipmentIds as $shipmentId) {
                $shipment = \App\Models\Shipment::lockForUpdate()->findOrFail($shipmentId);

                if ($shipment->status && $shipment->status->code !== 'MANIFESTED') {
                    throw new Exception("Only MANIFESTED shipments can be added. Shipment {$shipment->awb_number} is {$shipment->status->code}.");
                }

                $exists = BagShipment::where('shipment_id', $shipmentId)->exists();
                if ($exists) {
                    throw new Exception("Shipment {$shipment->awb_number} is already added to a bag.");
                }

                BagShipment::create([
                    'bag_id' => $bagId,
                    'shipment_id' => $shipmentId,
                ]);

                // Update shipment status to BAGGED
                $this->shipmentRepository->update($shipmentId, ['status_id' => $baggedStatusId]);

                // Tracking
                $this->trackingService->addTrackingUpdate(
                    $shipmentId,
                    $baggedStatusId,
                    'Origin',
                    "Added to Bag {$bag->bag_number}",
                    auth()->id()
                );

                // Audit Log
                $this->auditService->log(
                    'Bag',
                    'ADD_SHIPMENT',
                    Bag::class,
                    $bag->bag_number ?? $bag->id,
                    null,
                    ['shipment_id' => $shipmentId]
                );
            }
            
            $this->recalculateMetrics($bag);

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
    public function removeShipmentsFromBag(string $bagId, array $shipmentIds, bool $isCancellation = false): bool
    {
        return DB::transaction(function () use ($bagId, $shipmentIds, $isCancellation) {
            $bag = Bag::lockForUpdate()->findOrFail($bagId);
            
            if ($bag->status && $bag->status->code !== 'OPEN') {
                throw new Exception("Shipments can only be removed when Bag is in OPEN status.");
            }

            $manifestedStatusId = $this->getStatusId('MANIFESTED', 'SHIPMENT_STATUS');

            foreach ($shipmentIds as $shipmentId) {
                $shipment = \App\Models\Shipment::lockForUpdate()->findOrFail($shipmentId);
                BagShipment::where('bag_id', $bagId)
                           ->where('shipment_id', $shipmentId)
                           ->delete();
                           
                // Revert to MANIFESTED
                $this->shipmentRepository->update($shipmentId, ['status_id' => $manifestedStatusId]);

                // Tracking
                $trackingMessage = $isCancellation 
                    ? "Bag {$bag->bag_number} Cancelled"
                    : "Removed from Bag {$bag->bag_number}";

                $this->trackingService->addTrackingUpdate(
                    $shipmentId,
                    $manifestedStatusId,
                    'Origin',
                    $trackingMessage,
                    auth()->id()
                );

                if (!$isCancellation) {
                    $this->auditService->log(
                        'Bag',
                        'REMOVE_SHIPMENT',
                        Bag::class,
                        $bag->bag_number ?? $bag->id,
                        ['shipment_id' => $shipmentId],
                        null
                    );
                }
            }

            $this->recalculateMetrics($bag);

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
            $bag = Bag::lockForUpdate()->findOrFail($bagId);

            if ($bag->status && $bag->status->code !== 'OPEN') {
                throw new Exception("Only OPEN bag can be sealed.");
            }

            if ($bag->shipment_count < 1) {
                throw new Exception("At least one shipment is required to seal the bag.");
            }

            $this->bagRepository->update($bagId, [
                'status_id' => $statusId,
                'seal_number' => $sealNumber
            ]);

            // Add tracking to all shipments per instructions
            foreach ($bag->bagShipments as $ms) {
                $this->trackingService->addTrackingUpdate(
                    $ms->shipment_id,
                    $statusId, // Informational status
                    'Origin',
                    "Bag {$bag->bag_number} Sealed. Seal: {$sealNumber}",
                    auth()->id(),
                    false
                );
            }

            $this->auditService->log(
                'Bag',
                'SEAL',
                Bag::class,
                $bag->bag_number ?? $bag->id,
                ['status' => 'OPEN'],
                ['status' => 'SEALED', 'seal_number' => $sealNumber]
            );

            return true;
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
            $bag = Bag::lockForUpdate()->findOrFail($bagId);

            if ($bag->status && $bag->status->code !== 'SEALED') {
                throw new Exception("Only SEALED bag can be dispatched.");
            }

            $this->bagRepository->update($bagId, ['status_id' => $statusId]);
            
            $bagShipments = tap($bag->bagShipments, function ($shipments) {
                $shipments->load('shipment'); // Eager load
            });

            foreach ($bagShipments as $bagShipment) {
                $this->trackingService->addTrackingUpdate(
                    $bagShipment->shipment_id,
                    $statusId,
                    'Transit',
                    "Bag {$bag->bag_number} Dispatched. Seal: {$bag->seal_number}",
                    $updatedBy,
                    false
                );
            }

            $this->auditService->log(
                'Bag',
                'DISPATCH',
                Bag::class,
                $bag->bag_number ?? $bag->id,
                ['status' => 'SEALED'],
                ['status' => 'DISPATCHED']
            );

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
            $bag = Bag::lockForUpdate()->findOrFail($bagId);

            if ($bag->status && $bag->status->code !== 'DISPATCHED') {
                throw new Exception("Only DISPATCHED bag can be received.");
            }

            $bagShipments = tap($bag->bagShipments, function ($shipments) {
                $shipments->load('shipment');
            });

            if ($bagShipments->count() < 1) {
                throw new Exception("Cannot receive an empty bag.");
            }

            foreach ($bagShipments as $bagShipment) {
                if ($bagShipment->shipment && $bagShipment->shipment->trashed()) {
                    throw new Exception("Bag contains soft-deleted shipment {$bagShipment->shipment->awb_number}. Cannot receive.");
                }
            }

            $this->bagRepository->update($bagId, ['status_id' => $statusId]);
            
            foreach ($bagShipments as $bagShipment) {
                $this->trackingService->addTrackingUpdate(
                    $bagShipment->shipment_id,
                    $statusId,
                    'Destination',
                    "Bag {$bag->bag_number} Received. Seal: {$bag->seal_number}",
                    $updatedBy,
                    false
                );
            }

            $this->auditService->log(
                'Bag',
                'RECEIVE',
                Bag::class,
                $bag->bag_number ?? $bag->id,
                ['status' => 'DISPATCHED'],
                ['status' => 'RECEIVED']
            );

            return true;
        });
    }

    public function cancelBag(string $bagId, ?string $updatedBy = null): bool
    {
        return DB::transaction(function () use ($bagId, $updatedBy) {
            $bag = Bag::lockForUpdate()->findOrFail($bagId);

            if ($bag->status && $bag->status->code !== 'OPEN') {
                throw new Exception("Only OPEN bag can be cancelled.");
            }

            // Remove all shipments to cleanly revert them to MANIFESTED
            $shipmentIds = $bag->bagShipments()->pluck('shipment_id')->toArray();
            if (!empty($shipmentIds)) {
                $this->removeShipmentsFromBag($bagId, $shipmentIds, true);
            }

            $statusId = $this->getStatusId('CANCELLED', 'BAG_STATUS');
            $this->bagRepository->update($bagId, ['status_id' => $statusId]);

            $this->auditService->log(
                'Bag',
                'CANCEL',
                Bag::class,
                $bag->bag_number ?? $bag->id,
                ['status' => 'OPEN'],
                ['status' => 'CANCELLED']
            );

            return true;
        });
    }
}
