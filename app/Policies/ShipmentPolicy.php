<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Shipment;

class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view shipments');
    }

    public function view(User $user, Shipment $shipment): bool
    {
        if (!$user->hasPermissionTo('view shipments')) {
            return false;
        }

        // Delivery Staff: View Assigned Shipments Only
        if ($user->hasRole('Delivery Staff')) {
            return $shipment->assigned_driver_id === $user->id;
        }

        // Hub Managers / Branch Managers logic can go here (e.g., origin_branch_id == user->branch_id)
        if ($user->hasRole('Branch Manager')) {
            // Assuming user has a branch_id (if we added it later)
            // return $shipment->origin_branch_id === $user->branch_id || $shipment->destination_branch_id === $user->branch_id;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create shipments');
    }

    public function update(User $user, Shipment $shipment): bool
    {
        // Delivery Staff: No Shipment Editing (Only Tracking)
        if ($user->hasRole('Delivery Staff')) {
            return false;
        }

        return $user->hasPermissionTo('edit shipments');
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->hasPermissionTo('delete shipments');
    }
}
