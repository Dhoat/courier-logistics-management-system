<?php

namespace App\Policies;

use App\Models\Shipment;
use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\Customer;
use App\Services\OwnershipService;

class ShipmentPolicy
{
    protected OwnershipService $ownership;

    public function __construct(?OwnershipService $ownership = null)
    {
        $this->ownership = $ownership ?? app(OwnershipService::class);
    }

    public function viewAny(Authenticatable $user): bool
    {
        if ($user instanceof Customer) {
            return true; // Customers can view their own shipments
        }
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('view shipments');
    }

    private function checkBranchHubAccess(Authenticatable $user, Shipment $shipment): bool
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
            return $shipment->origin_branch_id === $user->branch_id 
                || $shipment->destination_branch_id === $user->branch_id;
        }

        if ($user->hasRole('Hub Manager')) {
            return $shipment->origin_hub_id === $user->hub_id 
                || $shipment->destination_hub_id === $user->hub_id;
        }

        return false;
    }

    public function view(Authenticatable $user, Shipment $shipment): bool
    {
        if ($user instanceof Customer) {
            return $this->ownership->ownsShipment($user, $shipment);
        }

        if ($user instanceof \App\Models\Driver) {
            return $shipment->assigned_driver_id === $user->legacy_user_id 
                || $shipment->driverAssignments()->where('driver_uuid', $user->id)->exists();
        }

        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('view shipments')) {
            return false;
        }

        // Delivery Staff: View Assigned Shipments Only
        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) {
            return $shipment->assigned_driver_id === $user->id 
                || $shipment->driverAssignments()->where('driver_id', $user->id)->exists();
        }

        return $this->checkBranchHubAccess($user, $shipment);
    }

    public function create(Authenticatable $user): bool
    {
        if ($user instanceof Customer) {
            return true;
        }
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('create shipments');
    }

    public function update(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->is_rto || $shipment->status?->code === \App\Enums\ShipmentStatus::DELIVERED->value) {
            return false;
        }

        if ($user instanceof Customer) {
            return false;
        }

        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('edit shipments')) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) {
            return false;
        }

        return $this->checkBranchHubAccess($user, $shipment);
    }

    public function delete(Authenticatable $user, Shipment $shipment): bool
    {
        return false; // Shipments are immutable operational records. Use cancellation workflow.
    }

    public function restore(Authenticatable $user, Shipment $shipment): bool
    {
        if ($user instanceof Customer || $user instanceof \App\Models\Driver) return false;
        return method_exists($user, 'hasRole') && ($user->hasRole('Admin') || $user->hasRole('Super Admin'));
    }

    public function forceDelete(Authenticatable $user, Shipment $shipment): bool
    {
        return false; // Shipments are immutable operational records. Use cancellation workflow.
    }

    public function deliver(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->is_rto) {
            return false;
        }

        if ($shipment->status?->code === \App\Enums\ShipmentStatus::DELIVERED->value) {
            return false;
        }

        $statusCode = $shipment->status?->code;
        if ($statusCode !== 'OOD' && $statusCode !== 'OUT_FOR_DELIVERY') {
            return false; // Shipment must be OUT_FOR_DELIVERY to be delivered
        }

        if ($user instanceof Customer) return false;

        if ($user instanceof \App\Models\Driver) {
            // Require valid Active Driver Assignment
            return $shipment->driverAssignments()
                            ->where('driver_uuid', $user->id)
                            ->where('status', 'ACTIVE')
                            ->exists();
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) {
            // Require valid Active Driver Assignment (handles both legacy driver_id and driver_uuid)
            return $shipment->driverAssignments()
                            ->where(function ($query) use ($user) {
                                $query->where('driver_id', $user->id);
                                $driverUuid = \App\Models\Driver::where('legacy_user_id', $user->id)->value('id');
                                if ($driverUuid) {
                                    $query->orWhere('driver_uuid', $driverUuid);
                                }
                            })
                            ->where('status', 'ACTIVE')
                            ->exists();
        }

        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('edit shipments')) {
            return false;
        }

        return $this->checkBranchHubAccess($user, $shipment);
    }

    public function viewPod(Authenticatable $user, Shipment $shipment): bool
    {
        if (!$shipment->pod_generated_at) {
            return false;
        }

        if ($user instanceof Customer) {
            return $this->ownership->ownsShipment($user, $shipment);
        }

        if ($user instanceof \App\Models\Driver) {
            return $shipment->driverAssignments()
                            ->where('driver_uuid', $user->id)
                            ->exists();
        }

        if (method_exists($user, 'hasRole') && ($user->hasRole('Super Admin') || $user->hasRole('Admin'))) {
            return true;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) {
            return $shipment->driverAssignments()
                            ->where('driver_id', $user->id)
                            ->exists();
        }

        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('view shipments')) {
            return false;
        }

        return $this->checkBranchHubAccess($user, $shipment);
    }

    public function scan(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->is_rto || $shipment->status?->code === \App\Enums\ShipmentStatus::DELIVERED->value) return false;
        if ($user instanceof Customer) return false;
        if ($user instanceof \App\Models\Driver) {
            return $shipment->driverAssignments()
                            ->where('driver_uuid', $user->id)
                            ->where('status', 'ACTIVE')
                            ->exists();
        }
        if (method_exists($user, 'hasRole') && $user->hasRole('Delivery Staff')) {
            return $shipment->driverAssignments()
                            ->where('driver_id', $user->id)
                            ->where('status', 'ACTIVE')
                            ->exists();
        }
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('scan shipments')) return false;
        return $this->checkBranchHubAccess($user, $shipment);
    }

    public function ndr(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->is_rto || $shipment->status?->code === \App\Enums\ShipmentStatus::DELIVERED->value) return false;
        if ($user instanceof Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('ndr shipments')) return false;
        return $this->checkBranchHubAccess($user, $shipment);
    }

    public function rto(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->is_rto || $shipment->status?->code === \App\Enums\ShipmentStatus::DELIVERED->value) return false;
        if ($user instanceof Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('rto shipments')) return false;
        return $this->checkBranchHubAccess($user, $shipment);
    }

    public function cancel(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->is_rto || $shipment->status?->code === \App\Enums\ShipmentStatus::DELIVERED->value) return false;
        if ($user instanceof Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('cancel shipments')) return false;
        return $this->checkBranchHubAccess($user, $shipment);
    }

    public function assignDriver(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->is_rto || $shipment->status?->code === \App\Enums\ShipmentStatus::DELIVERED->value) return false;
        if ($user instanceof Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('assign driver')) return false;
        return $this->checkBranchHubAccess($user, $shipment);
    }

    public function assignManifest(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->is_rto || $shipment->status?->code === \App\Enums\ShipmentStatus::DELIVERED->value) return false;
        if ($user instanceof Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('assign manifest')) return false;
        return $this->checkBranchHubAccess($user, $shipment);
    }

    public function assignBag(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->is_rto || $shipment->status?->code === \App\Enums\ShipmentStatus::DELIVERED->value) return false;
        if ($user instanceof Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('assign bag')) return false;
        return $this->checkBranchHubAccess($user, $shipment);
    }

    public function createPod(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->is_rto || $shipment->status?->code !== \App\Enums\ShipmentStatus::DELIVERED->value) return false;
        if ($user instanceof Customer) return false;
        if (!method_exists($user, 'hasPermissionTo') || !$user->hasPermissionTo('create pod')) return false;
        return $this->checkBranchHubAccess($user, $shipment);
    }
}
