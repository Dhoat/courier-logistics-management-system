<?php

namespace App\Services;

use App\Repositories\Contracts\ShipmentRepositoryInterface;
use App\Models\DeliveryPod;
use Illuminate\Support\Facades\DB;
use Exception;

class DeliveryService
{
    protected ShipmentRepositoryInterface $shipmentRepository;
    protected TrackingService $trackingService;

    public function __construct(
        ShipmentRepositoryInterface $shipmentRepository,
        TrackingService $trackingService
    ) {
        $this->shipmentRepository = $shipmentRepository;
        $this->trackingService = $trackingService;
    }

    /**
     * Assigns a delivery staff member to a shipment.
     */
    public function assignDeliveryStaff(string $shipmentId, string $staffId): bool
    {
        return DB::transaction(function () use ($shipmentId, $staffId) {
            
            // 1. Update Shipment record with driver allocation
            $this->shipmentRepository->update($shipmentId, [
                'assigned_driver_id' => $staffId,
                'assigned_at' => now(),
            ]);
            
            $shipment = $this->shipmentRepository->findOrFail($shipmentId);
            
            $driverName = \App\Models\User::find($staffId)?->name ?? 'Unknown';
            
            // 2. Log the assignment via TrackingHistory
            $this->trackingService->addTrackingUpdate(
                $shipmentId,
                $shipment->status_id,
                null,
                "Assigned to driver: {$driverName}",
                $staffId
            );

            return true;
        });
    }

    /**
     * Marks a shipment as Out For Delivery.
     */
    public function markOutForDelivery(string $shipmentId, string $statusId, ?string $updatedBy = null): bool
    {
        return DB::transaction(function () use ($shipmentId, $statusId, $updatedBy) {
            $this->shipmentRepository->update($shipmentId, ['status_id' => $statusId]);

            $this->trackingService->addTrackingUpdate(
                $shipmentId,
                $statusId,
                'Local Hub',
                "Shipment is Out For Delivery",
                $updatedBy
            );

            return true;
        });
    }

    /**
     * Completes the delivery, verifying rules, updating status, and generating a POD.
     */
    public function completeDelivery(string $shipmentId, string $statusId, array $podData, ?string $updatedBy = null): bool
    {
        return DB::transaction(function () use ($shipmentId, $statusId, $podData, $updatedBy) {
            $shipment = $this->shipmentRepository->findOrFail($shipmentId);

            if ($shipment->status && $shipment->status->code === 'DELIVERED') {
                throw new Exception("Shipment is already marked as delivered.");
            }

            // 1. Update Shipment Status
            $this->shipmentRepository->update($shipmentId, ['status_id' => $statusId]);

            // 2. Create Proof Of Delivery (POD)
            $podData['shipment_id'] = $shipmentId;
            $podData['delivered_by'] = $updatedBy;
            DeliveryPod::create($podData);

            // 3. Add Final Tracking Update
            $this->trackingService->addTrackingUpdate(
                $shipmentId,
                $statusId,
                'Destination',
                "Shipment Delivered successfully to " . ($podData['receiver_name'] ?? 'Receiver'),
                $updatedBy
            );

            return true;
        });
    }

    /**
     * Handles failed deliveries or exceptions (e.g. customer not available).
     */
    public function handleDeliveryException(string $shipmentId, string $statusId, string $reason, ?string $updatedBy = null): bool
    {
        return DB::transaction(function () use ($shipmentId, $statusId, $reason, $updatedBy) {
            $this->shipmentRepository->update($shipmentId, ['status_id' => $statusId]);

            $this->trackingService->addTrackingUpdate(
                $shipmentId,
                $statusId,
                'Field',
                "Delivery Exception: {$reason}",
                $updatedBy
            );

            return true;
        });
    }
}
