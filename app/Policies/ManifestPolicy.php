<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Manifest;

class ManifestPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->hasRole('Delivery Staff')) return false;
        return $user->hasPermissionTo('view manifests');
    }

    public function view(User $user, Manifest $manifest): bool
    {
        if ($user->hasRole('Delivery Staff')) return false;
        return $user->hasPermissionTo('view manifests');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create manifests');
    }

    public function update(User $user, Manifest $manifest): bool
    {
        return $user->hasPermissionTo('edit manifests');
    }

    public function delete(User $user, Manifest $manifest): bool
    {
        return $user->hasPermissionTo('delete manifests');
    }
}
