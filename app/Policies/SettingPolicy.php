<?php

namespace App\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\SystemSetting;

class SettingPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        if (method_exists($user, 'hasRole') && $user->hasRole('Customer Support')) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('view settings');
    }

    public function view(Authenticatable $user, SystemSetting $setting): bool
    {
        if (method_exists($user, 'hasRole') && $user->hasRole('Customer Support')) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('view settings');
    }

    public function create(Authenticatable $user): bool
    {
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('create settings');
    }

    public function update(Authenticatable $user, SystemSetting $setting): bool
    {
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('edit settings');
    }

    public function delete(Authenticatable $user, SystemSetting $setting): bool
    {
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('delete settings');
    }
}
