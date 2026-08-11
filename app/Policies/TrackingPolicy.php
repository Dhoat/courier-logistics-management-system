<?php

namespace App\Policies;

use App\Models\TrackingHistory;
use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\Customer;

class TrackingPolicy
{
    // Make Authenticatable optional for public tracking bypass
    public function viewAny(?Authenticatable $user): bool
    {
        if (!$user) return true; // Public bypass
        if ($user instanceof Customer) return true; // Customer bypass
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('view tracking');
    }

    public function view(?Authenticatable $user, TrackingHistory $trackingHistory): bool
    {
        if (!$user) return true; // Public bypass
        if ($user instanceof Customer) {
            // Technically TrackingHistory belongs to a shipment, we rely on the controller to filter.
            return true;
        }
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('view tracking');
    }

    public function create(Authenticatable $user): bool
    {
        if ($user instanceof Customer) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('create tracking');
    }

    public function update(Authenticatable $user, TrackingHistory $trackingHistory): bool
    {
        if ($user instanceof Customer) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('edit tracking');
    }

    public function delete(Authenticatable $user, TrackingHistory $trackingHistory): bool
    {
        if ($user instanceof Customer) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('delete tracking');
    }
}
