<?php

namespace App\Policies;

use App\Models\Shipment;
use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\Customer;
use App\Services\OwnershipService;

class PodPolicy
{
    protected OwnershipService $ownership;

    public function __construct(?OwnershipService $ownership = null)
    {
        $this->ownership = $ownership ?? app(OwnershipService::class);
    }

    public function download(Authenticatable $user, Shipment $shipment): bool
    {
        if (!$shipment->pod_generated_at) {
            return false;
        }

        if ($user instanceof Customer) {
            return $this->ownership->ownsShipment($user, $shipment);
        }

        if ($user instanceof \App\Models\Driver) {
            return $shipment->assigned_driver_id === $user->legacy_user_id 
                || $shipment->driverAssignments()->where('driver_uuid', $user->id)->exists();
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) {
            return $shipment->assigned_driver_id === $user->id 
                || $shipment->driverAssignments()->where('driver_id', $user->id)->exists();
        }

        return true; // Staff
    }

    public function upload(Authenticatable $user, Shipment $shipment): bool
    {
        if ($user instanceof Customer) {
            return false;
        }

        if ($user instanceof \App\Models\Driver) {
            return $shipment->assigned_driver_id === $user->legacy_user_id 
                || $shipment->driverAssignments()->where('driver_uuid', $user->id)->where('status', 'ACTIVE')->exists();
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) {
            return $shipment->assigned_driver_id === $user->id 
                || $shipment->driverAssignments()->where('driver_id', $user->id)->where('status', 'ACTIVE')->exists();
        }

        return method_exists($user, 'hasRole') && ($user->hasRole('Admin') || $user->hasRole('Super Admin'));
    }
}
