<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TrackingHistory;

class TrackingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view tracking');
    }

    public function view(User $user, TrackingHistory $trackingHistory): bool
    {
        return $user->hasPermissionTo('view tracking');
    }

    public function create(User $user): bool
    {
        // Delivery Staff has this permission in seeder, handles POD, status updates, exceptions.
        return $user->hasPermissionTo('create tracking');
    }

    public function update(User $user, TrackingHistory $trackingHistory): bool
    {
        return $user->hasPermissionTo('edit tracking');
    }

    public function delete(User $user, TrackingHistory $trackingHistory): bool
    {
        return $user->hasPermissionTo('delete tracking');
    }
}
