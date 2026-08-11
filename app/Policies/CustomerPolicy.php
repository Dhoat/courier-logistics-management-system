<?php

namespace App\Policies;

use App\Models\Customer;
use Illuminate\Contracts\Auth\Authenticatable;

class CustomerPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        if ($user instanceof Customer) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('view customers');
    }

    public function view(Authenticatable $user, Customer $customer): bool
    {
        if ($user instanceof Customer) {
            return $user->id === $customer->id;
        }
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('view customers');
    }

    public function create(Authenticatable $user): bool
    {
        if ($user instanceof Customer) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('create customers');
    }

    public function update(Authenticatable $user, Customer $customer): bool
    {
        if ($user instanceof Customer) {
            return $user->id === $customer->id;
        }
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('edit customers');
    }

    public function delete(Authenticatable $user, Customer $customer): bool
    {
        return false; // Immutable ledger
    }

    public function forceDelete(Authenticatable $user, Customer $customer): bool
    {
        return false; // Immutable ledger
    }
}
