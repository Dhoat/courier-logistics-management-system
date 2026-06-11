<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SystemSetting;

class SettingPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->hasRole('Customer Support')) return false;
        return $user->hasPermissionTo('view settings');
    }

    public function view(User $user, SystemSetting $setting): bool
    {
        if ($user->hasRole('Customer Support')) return false;
        return $user->hasPermissionTo('view settings');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create settings');
    }

    public function update(User $user, SystemSetting $setting): bool
    {
        return $user->hasPermissionTo('edit settings');
    }

    public function delete(User $user, SystemSetting $setting): bool
    {
        return $user->hasPermissionTo('delete settings');
    }
}
