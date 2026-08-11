<?php

namespace App\Policies;

use App\Models\DeliveryRunSheet;
use App\Models\Customer;
use Illuminate\Contracts\Auth\Authenticatable;

class DeliveryRunSheetPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        if ($user instanceof Customer) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('view drs');
    }

    private function checkBranchHubAccess(Authenticatable $user, DeliveryRunSheet $deliveryRunSheet): bool
    {
        if (!method_exists($user, 'hasRole')) {
            return false;
        }

        if ($user->hasRole('Super Admin') || $user->hasRole('Admin')) {
            return true;
        }

        if ($user->hasRole('Operations Manager')) {
            return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('cross_branch_access');
        }

        if ($user->hasRole('Branch Manager')) {
            return $deliveryRunSheet->branch_id === $user->branch_id;
        }

        if ($user->hasRole('Hub Manager')) {
            return false;
        }

        return false;
    }

    public function view(Authenticatable $user, DeliveryRunSheet $deliveryRunSheet): bool
    {
        if ($user instanceof Customer) return false;

        if ($user instanceof \App\Models\Driver) {
            return $user->id === $deliveryRunSheet->driver_uuid || ($user->legacy_user_id && $user->legacy_user_id === $deliveryRunSheet->driver_id);
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) {
            return $user->id === $deliveryRunSheet->driver_id;
        }

        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('view drs')) {
            return false;
        }

        return $this->checkBranchHubAccess($user, $deliveryRunSheet);
    }

    public function create(Authenticatable $user): bool
    {
        if ($user instanceof Customer || $user instanceof \App\Models\Driver) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('create drs');
    }

    public function update(Authenticatable $user, DeliveryRunSheet $deliveryRunSheet): bool
    {
        $statusUpper = strtoupper($deliveryRunSheet->status);
        if ($statusUpper === 'COMPLETED' || $statusUpper === 'CLOSED') {
            return false; // COMPLETED / CLOSED is immutable
        }

        if ($user instanceof Customer || $user instanceof \App\Models\Driver) return false;

        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) {
            return false; // Delivery Staff cannot edit the DRS itself (metadata)
        }

        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('edit drs')) {
            return false;
        }

        return $this->checkBranchHubAccess($user, $deliveryRunSheet);
    }

    public function delete(Authenticatable $user, DeliveryRunSheet $deliveryRunSheet): bool
    {
        return false; // Cancellation allowed with AuditLog. Hard delete blocked.
    }

    public function restore(Authenticatable $user, DeliveryRunSheet $deliveryRunSheet): bool
    {
        if ($user instanceof Customer || $user instanceof \App\Models\Driver) return false;
        return method_exists($user, 'hasRole') && ($user->hasRole('Admin') || $user->hasRole('Super Admin'));
    }

    public function forceDelete(Authenticatable $user, DeliveryRunSheet $deliveryRunSheet): bool
    {
        return false; // Immutable
    }
}
