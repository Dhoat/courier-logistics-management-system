<?php

namespace App\Services;

use App\Models\PickupRequest;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

class PickupService
{
    /**
     * Engine for processing Pickup workflows.
     * Pickup is an operational workflow completely independent from Shipment status.
     */

    public function createPickupRequest(string $shipmentId, ?string $scheduledAt = null): PickupRequest
    {
        return PickupRequest::create([
            'shipment_id' => $shipmentId,
            'status' => 'PENDING',
            'scheduled_at' => $scheduledAt,
        ]);
    }

    public function completePickup(PickupRequest $pickupRequest, User $driver): void
    {
        DB::transaction(function () use ($pickupRequest, $driver) {
            if ($pickupRequest->status === 'COMPLETED') {
                throw new Exception("Pickup request is already completed.");
            }

            $pickupRequest->update([
                'status' => 'COMPLETED',
                'completed_at' => now(),
            ]);

            // Here we can trigger the standard Courier Hub Pipeline
            // For example: $shipment->status = BOOKED / PENDING_MANIFEST
        });
    }
}
