<?php

namespace App\Services;

use App\Models\Shipment;
use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\Customer;

class OwnershipService
{
    /**
     * Generic strategy to determine if an Authenticatable owns a Shipment.
     */
    public function ownsShipment(Authenticatable $user, Shipment $shipment): bool
    {
        if ($user instanceof Customer) {
            // Sender check
            if ($shipment->sender_id === $user->id) {
                return true;
            }
            
            // Receiver phone check (e.g. for guest tracking)
            if ($shipment->receiver_phone === $user->mobile) {
                return true;
            }
            
            // Future check: Corporate Account
            // if ($shipment->customer_id === $user->id) return true;
            
            return false;
        }

        // Add additional logic here if Drivers or Admins have dynamic "ownership"
        // beyond the standard roles.
        
        return false;
    }
}
