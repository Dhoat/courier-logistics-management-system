<?php

namespace App\Policies;

use App\Models\ShipmentScan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

use Illuminate\Contracts\Auth\Authenticatable;

class ShipmentScanPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(Authenticatable $user): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        return method_exists($user, 'hasRole') && $user->hasRole(['Super Admin', 'Admin', 'Operations Manager', 'Branch Manager', 'Hub Manager']);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(Authenticatable $user, ShipmentScan $shipmentScan): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        return method_exists($user, 'hasRole') && $user->hasRole(['Super Admin', 'Admin', 'Operations Manager', 'Branch Manager', 'Hub Manager']);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(Authenticatable $user): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        return method_exists($user, 'hasRole') && $user->hasRole(['Super Admin', 'Admin', 'Operations Manager', 'Branch Manager', 'Hub Manager']);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(Authenticatable $user, ShipmentScan $shipmentScan): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(Authenticatable $user, ShipmentScan $shipmentScan): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(Authenticatable $user, ShipmentScan $shipmentScan): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(Authenticatable $user, ShipmentScan $shipmentScan): bool
    {
        return false;
    }
}
