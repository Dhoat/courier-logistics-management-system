<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BranchScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        // If not authenticated or hasRole does not exist or user is super admin, do not scope
        if (!$user || !method_exists($user, 'hasRole') || $user->hasRole('Super Admin')) {
            return;
        }

        // Filter for Branch Manager
        if ($user->hasRole('Branch Manager')) {
            $modelClass = get_class($model);
            
            if ($modelClass === \App\Models\Shipment::class) {
                $builder->where(function ($query) use ($user) {
                    $query->where('origin_branch_id', $user->branch_id)
                          ->orWhere('destination_branch_id', $user->branch_id);
                });
            } elseif ($modelClass === \App\Models\Manifest::class || $modelClass === \App\Models\Bag::class) {
                $builder->where(function ($query) use ($user) {
                    $query->where(function ($q) use ($user) {
                        $q->where('source_type', \App\Models\Branch::class)
                          ->where('source_id', $user->branch_id);
                    })->orWhere(function ($q) use ($user) {
                        $q->where('destination_type', \App\Models\Branch::class)
                          ->where('destination_id', $user->branch_id);
                    });
                });
            } elseif ($modelClass === \App\Models\DeliveryRunSheet::class) {
                $builder->where('branch_id', $user->branch_id);
            } elseif ($modelClass === \App\Models\PickupRequest::class) {
                $builder->whereHas('shipment', function ($q) use ($user) {
                    $q->where('origin_branch_id', $user->branch_id)
                      ->orWhere('destination_branch_id', $user->branch_id);
                });
            }
        }
    }
}
