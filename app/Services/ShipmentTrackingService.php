<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\DriverLocation;

class ShipmentTrackingService
{
    /**
     * Store the current driver location and push it to real-time engines.
     * Future WebSockets / Redis will be implemented here.
     */
    public function updateLocation(string $driverId, string $shipmentId, float $lat, float $lng, array $metadata = []): void
    {
        // For dual-key compatibility:
        $driverUuid = \App\Models\Driver::where('legacy_user_id', $driverId)->value('id') ?? $driverId;

        // 1. Store in historical DB table
        DriverLocation::create([
            'driver_id' => $driverId,
            'driver_uuid' => $driverUuid,
            'shipment_id' => $shipmentId,
            'latitude' => $lat,
            'longitude' => $lng,
            'accuracy' => $metadata['accuracy'] ?? null,
            'speed' => $metadata['speed'] ?? null,
            'heading' => $metadata['heading'] ?? null,
            'battery_level' => $metadata['battery_level'] ?? null,
            'is_mock_location' => $metadata['is_mock_location'] ?? false,
            'captured_at' => $metadata['captured_at'] ?? now(),
        ]);

        // 2. Prepare for Phase 9 Real-Time
        // e.g., Redis::publish("shipment.{$shipmentId}.location", json_encode([...]));
    }

    /**
     * Get the latest known location.
     */
    public function getLatestLocation(string $shipmentId): ?DriverLocation
    {
        return DriverLocation::where('shipment_id', $shipmentId)->latest('captured_at')->first();
    }
}
