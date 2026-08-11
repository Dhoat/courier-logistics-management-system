<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\SystemSetting;
use App\Models\LkpStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use App\Events\RtoInitiated;
use App\Enums\ShipmentStatus;
use Illuminate\Support\Str;
use Carbon\Carbon;

class RtoService
{
    protected RtoChargeEngine $chargeEngine;
    protected AWBService $awbService;
    protected TrackingService $trackingService;

    public function __construct(
        RtoChargeEngine $chargeEngine, 
        AWBService $awbService,
        TrackingService $trackingService
    ) {
        $this->chargeEngine = $chargeEngine;
        $this->awbService = $awbService;
        $this->trackingService = $trackingService;
    }

    /**
     * Prevent duplicate active RTOs
     */
    protected function validateRtoEligibility(Shipment $shipment): void
    {
        $limitSetting = SystemSetting::where('setting_key', 'max_active_rto_per_shipment')->first();
        $limit = $limitSetting ? (int) $limitSetting->setting_value : 1;

        $cancelledStatusId = LkpStatus::where('code', ShipmentStatus::RTO_CANCELLED->value)->value('id');

        $activeCount = Shipment::where('parent_shipment_id', $shipment->id)
            ->when($cancelledStatusId, function ($query) use ($cancelledStatusId) {
                return $query->where('status_id', '!=', $cancelledStatusId);
            })
            ->count();

        if ($activeCount >= $limit) {
            throw ValidationException::withMessages([
                'rto' => 'Maximum active RTO limit reached for this shipment.'
            ]);
        }
    }

    /**
     * Core method to generate a reverse shipment.
     */
    public function createReverseShipment(Shipment $shipment): Shipment
    {
        return Cache::lock('create-rto-'.$shipment->id, 10)->block(5, function () use ($shipment) {
            
            $this->validateRtoEligibility($shipment);

            return DB::transaction(function () use ($shipment) {
                // Lock parent
                $parent = Shipment::where('id', $shipment->id)->lockForUpdate()->firstOrFail();

                // Get ID for RTO Initiated status
                $rtoInitiatedStatusId = LkpStatus::where('code', ShipmentStatus::RTO_INITIATED->value)->value('id');
                $rtoParentStatusId = LkpStatus::where('code', ShipmentStatus::RTO->value)->value('id');

                $rtoCharge = $this->chargeEngine->calculate($parent);

                // Clone Field Mapping
                $newId = (string) Str::uuid();
                $newAwb = $this->awbService->generateAwbNumber();

                $reverseShipment = Shipment::create([
                    'id' => $newId,
                    'awb_number' => $newAwb,
                    'parent_shipment_id' => $parent->id,
                    'is_rto' => true,
                    'shipment_date' => Carbon::now(),
                    'sender_id' => $parent->sender_id,
                    'receiver_name' => $parent->receiver_name,
                    'receiver_phone' => $parent->receiver_phone,
                    'receiver_address' => $parent->receiver_address,
                    
                    // Reversed Branches/Hubs
                    'origin_branch_id' => $parent->destination_branch_id,
                    'destination_branch_id' => $parent->origin_branch_id,
                    'origin_hub_id' => $parent->destination_hub_id,
                    'destination_hub_id' => $parent->origin_hub_id,
                    
                    'parcel_type_id' => $parent->parcel_type_id,
                    'weight' => $parent->weight,
                    'dimensions' => $parent->dimensions,
                    'status_id' => $rtoInitiatedStatusId,
                    
                    // Reset
                    'assigned_driver_id' => null,
                    'assigned_at' => null,
                    'delivery_attempts' => 0,
                    'last_attempt_at' => null,
                    
                    // Recalculated
                    'rate_card_id' => null, // Or logic to map to an RTO rate card if implemented
                    'calculated_freight' => $rtoCharge,
                    'fuel_surcharge' => 0, // Fallback logic handles total in the calculate method for now
                    'cod_surcharge' => 0,
                    'total_charges' => $rtoCharge,
                    'rto_charge' => $rtoCharge, // Storing explicitly if needed, but it's on parent too
                ]);

                // Update Parent
                $parent->update([
                    'status_id' => $rtoParentStatusId,
                    'rto_charge' => $rtoCharge
                ]);

                // Tracking Histories
                $this->trackingService->addTrackingUpdate(
                    $parent->id, 
                    $rtoParentStatusId, 
                    null, 
                    'Converted to RTO'
                );

                $this->trackingService->addTrackingUpdate(
                    $reverseShipment->id, 
                    $rtoInitiatedStatusId, 
                    null, 
                    'Return to Origin Initiated'
                );

                // Fire Event
                event(new RtoInitiated($reverseShipment, $parent));

                // Log Activity on both
                activity()
                    ->performedOn($reverseShipment)
                    ->log('RTO Initiated');
                    
                activity()
                    ->performedOn($parent)
                    ->log('Converted to RTO');

                return $reverseShipment;
            });
        });
    }
}
