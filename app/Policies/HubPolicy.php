<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Hub;

class HubPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view hubs');
    }

    public function view(User $user, Hub $hub): bool
    {
        return $user->hasPermissionTo('view hubs');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create hubs');
    }

    public function update(User $user, Hub $hub): bool
    {
        return $user->hasPermissionTo('edit hubs');
    }

    public function delete(User $user, Hub $hub): bool
    {
        return $user->hasPermissionTo('delete hubs');
    }
}
