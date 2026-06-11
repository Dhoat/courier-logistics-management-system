<?php

namespace App\Services;

use App\Repositories\Contracts\ManifestRepositoryInterface;
use App\Repositories\Contracts\ShipmentRepositoryInterface;
use App\Models\Manifest;
use App\Models\ManifestShipment;
use Illuminate\Support\Facades\DB;
use Exception;

class ManifestService
{
    protected ManifestRepositoryInterface $manifestRepository;
    protected ShipmentRepositoryInterface $shipmentRepository;
    protected TrackingService $trackingService;

    public function __construct(
        ManifestRepositoryInterface $manifestRepository,
        ShipmentRepositoryInterface $shipmentRepository,
        TrackingService $trackingService
    ) {
        $this->manifestRepository = $manifestRepository;
        $this->shipmentRepository = $shipmentRepository;
        $this->trackingService = $trackingService;
    }

    /**
     * Creates a new manifest.
     *
     * @param array $data
     * @return Manifest
     */
    public function createManifest(array $data): Manifest
    {
        return DB::transaction(function () use ($data) {
            return $this->manifestRepository->create($data);
        });
    }

    /**
     * Adds multiple shipments to a manifest, enforcing business rules.
     *
     * @param string $manifestId
     * @param array $shipmentIds
     * @param string $statusId
     * @return bool
     * @throws Exception
     */
    public function addShipmentsToManifest(string $manifestId, array $shipmentIds, string $statusId): bool
    {
        return DB::transaction(function () use ($manifestId, $shipmentIds, $statusId) {
            $manifest = $this->manifestRepository->findOrFail($manifestId);

            foreach ($shipmentIds as $shipmentId) {
                $shipment = $this->shipmentRepository->findOrFail($shipmentId);

                // Rule: Prevent adding delivered shipments
                if ($shipment->status && $shipment->status->code === 'DELIVERED') {
                    throw new Exception("Cannot add delivered shipment {$shipment->awb_number} to manifest.");
                }

                // Rule: Prevent duplicate shipment assignments to the same manifest
                $exists = ManifestShipment::where('manifest_id', $manifestId)
                                          ->where('shipment_id', $shipmentId)
                                          ->exists();
                if ($exists) {
                    throw new Exception("Shipment {$shipment->awb_number} is already added to this manifest.");
                }

                ManifestShipment::create([
                    'manifest_id' => $manifestId,
                    'shipment_id' => $shipmentId,
                    'status_id' => $statusId
                ]);
            }
            
            return true;
        });
    }

    /**
     * Removes shipments from a manifest.
     *
     * @param string $manifestId
     * @param array $shipmentIds
     * @return bool
     */
    public function removeShipmentsFromManifest(string $manifestId, array $shipmentIds): bool
    {
        return DB::transaction(function () use ($manifestId, $shipmentIds) {
            ManifestShipment::where('manifest_id', $manifestId)
                            ->whereIn('shipment_id', $shipmentIds)
                            ->delete();
            return true;
        });
    }

    /**
     * Dispatches a manifest and logs tracking history for all its shipments.
     *
     * @param string $manifestId
     * @param string $statusId
     * @param string|null $updatedBy
     * @return bool
     */
    public function dispatchManifest(string $manifestId, string $statusId, ?string $updatedBy = null): bool
    {
        return DB::transaction(function () use ($manifestId, $statusId, $updatedBy) {
            $this->manifestRepository->update($manifestId, ['status_id' => $statusId]);
            
            $manifest = $this->manifestRepository->findOrFail($manifestId);

            // Update tracking for all linked shipments
            $manifestShipments = tap($manifest->manifestShipments, function ($shipments) {
                $shipments->load('shipment'); // Eager load
            });

            foreach ($manifestShipments as $manifestShipment) {
                $this->trackingService->addTrackingUpdate(
                    $manifestShipment->shipment_id,
                    $statusId,
                    'Transit', // Default location phase
                    "Manifest {$manifest->manifest_number} Dispatched",
                    $updatedBy
                );
            }

            return true;
        });
    }

    /**
     * Receives a manifest and logs tracking history for all its shipments.
     *
     * @param string $manifestId
     * @param string $statusId
     * @param string|null $updatedBy
     * @return bool
     */
    public function receiveManifest(string $manifestId, string $statusId, ?string $updatedBy = null): bool
    {
        return DB::transaction(function () use ($manifestId, $statusId, $updatedBy) {
            $this->manifestRepository->update($manifestId, ['status_id' => $statusId]);
            
            $manifest = $this->manifestRepository->findOrFail($manifestId);

            // Update tracking for all linked shipments
            $manifestShipments = tap($manifest->manifestShipments, function ($shipments) {
                $shipments->load('shipment'); // Eager load
            });

            foreach ($manifestShipments as $manifestShipment) {
                $this->trackingService->addTrackingUpdate(
                    $manifestShipment->shipment_id,
                    $statusId,
                    'Destination', // Default location phase
                    "Manifest {$manifest->manifest_number} Received",
                    $updatedBy
                );
            }

            return true;
        });
    }
}
