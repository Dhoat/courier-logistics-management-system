<?php

namespace App\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\AuditLog;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

class AuditLogPolicy
{
    private function userHasPermission(Authenticatable $user, string $permission): bool
    {
        if (!method_exists($user, 'hasPermissionTo')) {
            return false;
        }

        try {
            return $user->hasPermissionTo($permission);
        } catch (PermissionDoesNotExist $e) {
            return false;
        }
    }

    public function viewAny(Authenticatable $user): bool
    {
        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }
        return $this->userHasPermission($user, 'view audit_logs');
    }

    public function view(Authenticatable $user, AuditLog $auditLog): bool
    {
        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }
        return $this->userHasPermission($user, 'view audit_logs');
    }

    public function create(Authenticatable $user): bool
    {
        return false;
    }

    public function update(Authenticatable $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(Authenticatable $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function restore(Authenticatable $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function forceDelete(Authenticatable $user, AuditLog $auditLog): bool
    {
        return false;
    }
}
