<?php

namespace App\Policies;

use App\Models\PickupRequest;
use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\Customer;

class PickupRequestPolicy
{
    public function view(Authenticatable $user, PickupRequest $pickupRequest): bool
    {
        if ($user instanceof Customer) {
            return $pickupRequest->shipment->sender_id === $user->id;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) {
            // Check assignments engine (simplified)
            return $pickupRequest->assignments()->where('driver_id', $user->id)->exists();
        }

        return true; // Staff can view
    }

    public function complete(Authenticatable $user, PickupRequest $pickupRequest): bool
    {
        if ($user instanceof Customer) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) {
            return $pickupRequest->assignments()->where('driver_id', $user->id)->exists();
        }

        return method_exists($user, 'hasRole') && ($user->hasRole('Admin') || $user->hasRole('Super Admin'));
    }
}
