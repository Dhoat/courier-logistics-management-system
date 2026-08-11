<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Manifest;

use Illuminate\Contracts\Auth\Authenticatable;

class ManifestPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('view manifests');
    }

    private function checkBranchHubAccess(Authenticatable $user, Manifest $manifest): bool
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
            return ($manifest->source_type === \App\Models\Branch::class && $manifest->source_id === $user->branch_id)
                || ($manifest->destination_type === \App\Models\Branch::class && $manifest->destination_id === $user->branch_id);
        }

        if ($user->hasRole('Hub Manager')) {
            return ($manifest->source_type === \App\Models\Hub::class && $manifest->source_id === $user->hub_id)
                || ($manifest->destination_type === \App\Models\Hub::class && $manifest->destination_id === $user->hub_id);
        }

        return false;
    }

    public function view(Authenticatable $user, Manifest $manifest): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('view manifests')) return false;
        
        return $this->checkBranchHubAccess($user, $manifest);
    }

    public function create(Authenticatable $user): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('create manifests');
    }

    public function update(Authenticatable $user, Manifest $manifest): bool
    {
        if ($manifest->status?->code === 'SEALED' || 
            $manifest->status?->code === 'DISPATCHED') {
            return false;
        }

        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('edit manifests')) return false;

        return $this->checkBranchHubAccess($user, $manifest);
    }

    public function delete(Authenticatable $user, Manifest $manifest): bool
    {
        return false; // Immutable. Use cancellation workflow for DRAFT.
    }

    public function restore(Authenticatable $user, Manifest $manifest): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        return method_exists($user, 'hasRole') && ($user->hasRole('Admin') || $user->hasRole('Super Admin'));
    }

    public function forceDelete(Authenticatable $user, Manifest $manifest): bool
    {
        return false; // Immutable.
    }

    public function seal(Authenticatable $user, Manifest $manifest): bool
    {
        if ($manifest->status?->code !== 'DRAFT') return false;
        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('seal manifests')) return false;
        return $this->checkBranchHubAccess($user, $manifest);
    }

    public function dispatch(Authenticatable $user, Manifest $manifest): bool
    {
        if ($manifest->status?->code !== 'SEALED') return false;
        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('dispatch manifests')) return false;
        return $this->checkBranchHubAccess($user, $manifest);
    }

    public function receive(Authenticatable $user, Manifest $manifest): bool
    {
        if ($manifest->status?->code !== 'DISPATCHED') return false;
        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('receive manifests')) return false;
        return $this->checkBranchHubAccess($user, $manifest);
    }

    public function cancel(Authenticatable $user, Manifest $manifest): bool
    {
        if ($manifest->status?->code !== 'DRAFT') return false;
        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('cancel manifests')) return false;
        return $this->checkBranchHubAccess($user, $manifest);
    }

    public function addShipment(Authenticatable $user, Manifest $manifest): bool
    {
        if ($manifest->status?->code !== 'DRAFT') return false;
        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('add shipment to manifest')) return false;
        return $this->checkBranchHubAccess($user, $manifest);
    }

    public function removeShipment(Authenticatable $user, Manifest $manifest): bool
    {
        if ($manifest->status?->code !== 'DRAFT') return false;
        if ($user instanceof \App\Models\Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('remove shipment from manifest')) return false;
        return $this->checkBranchHubAccess($user, $manifest);
    }
}
