<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Bag;

class BagPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->hasRole('Delivery Staff')) return false;
        return $user->hasPermissionTo('view bags');
    }

    public function view(User $user, Bag $bag): bool
    {
        if ($user->hasRole('Delivery Staff')) return false;
        return $user->hasPermissionTo('view bags');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create bags');
    }

    public function update(User $user, Bag $bag): bool
    {
        return $user->hasPermissionTo('edit bags');
    }

    public function delete(User $user, Bag $bag): bool
    {
        return $user->hasPermissionTo('delete bags');
    }
}
