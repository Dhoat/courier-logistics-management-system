<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

class OnDemandService
{
    /**
     * Engine for processing On-Demand instant deliveries.
     * Isolated from the Courier Engine (Manifests/Bags).
     */

    public function assignDriver(Shipment $shipment, User $driver): void
    {
        // Implementation for on-demand assignment, totally bypassing courier operations
        if ($shipment->status->code !== 'BOOKED' && $shipment->status->code !== 'PENDING_PICKUP') {
            throw new Exception("Shipment is not ready for On-Demand assignment.");
        }

        // Add driver assignment logic here (using DriverAssignment polymorphic model)
    }

    public function processDelivery(Shipment $shipment, User $driver, array $podData): void
    {
        // Direct delivery without OUT_FOR_DELIVERY DRS constraints
    }
}
