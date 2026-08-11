<?php

namespace App\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\AuditLog;

class AuditLogPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        if (!method_exists($user, 'hasPermissionTo')) {
            return false;
        }
        return $user->hasPermissionTo('view audit_logs') || (method_exists($user, 'hasRole') && $user->hasRole('Super Admin'));
    }

    public function view(Authenticatable $user, AuditLog $auditLog): bool
    {
        if (!method_exists($user, 'hasPermissionTo')) {
            return false;
        }
        return $user->hasPermissionTo('view audit_logs') || (method_exists($user, 'hasRole') && $user->hasRole('Super Admin'));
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
