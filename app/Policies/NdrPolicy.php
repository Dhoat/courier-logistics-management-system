<?php

namespace App\Policies;

use App\Models\Ndr;
use App\Models\User;
use Illuminate\Auth\Access\Response;

use Illuminate\Contracts\Auth\Authenticatable;

class NdrPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(Authenticatable $user): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        if ($user instanceof \App\Models\Driver) return true;
        return method_exists($user, 'hasRole') && $user->hasRole(['Admin', 'Operations Manager', 'Customer Support', 'Branch Manager', 'Hub Manager', 'Delivery Staff']);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(Authenticatable $user, Ndr $ndr): bool
    {
        if ($user instanceof \App\Models\Customer) return false;

        if ($user instanceof \App\Models\Driver) {
            return $ndr->driver_id === $user->legacy_user_id;
        }

        if (!method_exists($user, 'hasRole')) return false;

        if ($user->hasRole(['Admin', 'Operations Manager', 'Customer Support'])) {
            return true;
        }

        if ($user->hasRole('Delivery Staff')) {
            return $ndr->driver_id === $user->id;
        }

        $shipment = $ndr->shipment;

        if ($user->hasRole('Branch Manager')) {
            return $shipment->origin_branch_id === $user->branch_id 
                || $shipment->destination_branch_id === $user->branch_id;
        }

        if ($user->hasRole('Hub Manager')) {
            return $shipment->origin_hub_id === $user->hub_id 
                || $shipment->destination_hub_id === $user->hub_id;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(Authenticatable $user): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        if ($user instanceof \App\Models\Driver) return true;
        return method_exists($user, 'hasRole') && $user->hasRole(['Admin', 'Operations Manager', 'Delivery Staff']);
    }

    /**
     * Determine whether the user can update the model.
     * (We use this for Resolve logic).
     */
    public function update(Authenticatable $user, Ndr $ndr): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        if ($user instanceof \App\Models\Driver) return false;

        if (!method_exists($user, 'hasRole')) return false;

        if ($user->hasRole('Delivery Staff')) {
            return false;
        }

        if ($user->hasRole(['Admin', 'Operations Manager', 'Customer Support'])) {
            return true;
        }

        $shipment = $ndr->shipment;

        if ($user->hasRole('Branch Manager')) {
            return $shipment->origin_branch_id === $user->branch_id 
                || $shipment->destination_branch_id === $user->branch_id;
        }

        if ($user->hasRole('Hub Manager')) {
            return $shipment->origin_hub_id === $user->hub_id 
                || $shipment->destination_hub_id === $user->hub_id;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(Authenticatable $user, Ndr $ndr): bool
    {
        if ($user instanceof \App\Models\Customer) return false;
        return method_exists($user, 'hasRole') && $user->hasRole(['Admin']);
    }
}
