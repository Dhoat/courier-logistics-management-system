<?php

namespace App\Policies;

use App\Models\Shipment;
use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\Customer;
use App\Services\OwnershipService;

class OnDemandShipmentPolicy
{
    protected OwnershipService $ownership;

    public function __construct(?OwnershipService $ownership = null)
    {
        $this->ownership = $ownership ?? app(OwnershipService::class);
    }

    public function view(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->service_type !== 'ON_DEMAND') {
            return false;
        }

        if ($user instanceof Customer) {
            return $this->ownership->ownsShipment($user, $shipment);
        }

        return true; // Simplify for now, assuming staff can view
    }

    // Other actions (create, update) can follow similar isolated logic
}
