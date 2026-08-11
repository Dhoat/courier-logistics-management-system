<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Bag;

use Illuminate\Contracts\Auth\Authenticatable;

class BagPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('view bags');
    }

    private function checkBranchHubAccess(Authenticatable $user, Bag $bag): bool
    {
        if (!method_exists($user, 'hasRole')) {
            return false;
        }

        if ($user->hasRole('Super Admin') || $user->hasRole('Admin')) {
            return true;
        }

        if (method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('cross_branch_access')) {
            return true;
        }

        if ($user->hasRole('Operations Manager')) {
            return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('cross_branch_access');
        }

        if ($user->hasRole('Branch Manager')) {
            return ($bag->source_type === \App\Models\Branch::class && $bag->source_id === $user->branch_id)
                || ($bag->destination_type === \App\Models\Branch::class && $bag->destination_id === $user->branch_id);
        }

        if ($user->hasRole('Hub Manager')) {
            return ($bag->source_type === \App\Models\Hub::class && $bag->source_id === $user->hub_id)
                || ($bag->destination_type === \App\Models\Hub::class && $bag->destination_id === $user->hub_id);
        }

        return false;
    }

    public function view(Authenticatable $user, Bag $bag): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('view bags')) return false;

        return $this->checkBranchHubAccess($user, $bag);
    }

    public function create(Authenticatable $user): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('create bags');
    }

    public function update(Authenticatable $user, Bag $bag): bool
    {
        if ($bag->status?->code === 'SEALED' || 
            $bag->status?->code === 'DISPATCHED') {
            return false;
        }

        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('edit bags')) return false;

        return $this->checkBranchHubAccess($user, $bag);
    }

    public function delete(Authenticatable $user, Bag $bag): bool
    {
        return false; // Immutable. Use cancellation workflow.
    }

    public function restore(Authenticatable $user, Bag $bag): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        return method_exists($user, 'hasRole') && ($user->hasRole('Admin') || $user->hasRole('Super Admin'));
    }

    public function forceDelete(Authenticatable $user, Bag $bag): bool
    {
        return false; // Immutable.
    }

    public function seal(Authenticatable $user, Bag $bag): bool
    {
        if ($bag->status?->code !== 'OPEN') return false;
        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('seal bags')) return false;
        return $this->checkBranchHubAccess($user, $bag);
    }

    public function dispatch(Authenticatable $user, Bag $bag): bool
    {
        if ($bag->status?->code !== 'SEALED') return false;
        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('dispatch bags')) return false;
        return $this->checkBranchHubAccess($user, $bag);
    }

    public function receive(Authenticatable $user, Bag $bag): bool
    {
        if ($bag->status?->code !== 'DISPATCHED') return false;
        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('receive bags')) return false;
        return $this->checkBranchHubAccess($user, $bag);
    }

    public function cancel(Authenticatable $user, Bag $bag): bool
    {
        if ($bag->status?->code !== 'OPEN') return false;
        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('cancel bags')) return false;
        return $this->checkBranchHubAccess($user, $bag);
    }

    public function addShipment(Authenticatable $user, Bag $bag): bool
    {
        if ($bag->status?->code !== 'OPEN') return false;
        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('add shipment to bag')) return false;
        return $this->checkBranchHubAccess($user, $bag);
    }

    public function removeShipment(Authenticatable $user, Bag $bag): bool
    {
        if ($bag->status?->code !== 'OPEN') return false;
        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('remove shipment from bag')) return false;
        return $this->checkBranchHubAccess($user, $bag);
    }
}
