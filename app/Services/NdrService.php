<?php

namespace App\Services;

use App\Enums\NdrAction;
use App\Enums\NdrStatus;
use App\Enums\ShipmentStatus;
use App\Events\NdrCreated;
use App\Events\NdrResolved;
use App\Models\LkpNdrReason;
use App\Models\LkpStatus;
use App\Models\Ndr;
use App\Models\Shipment;
use App\Models\TrackingHistory;
use Illuminate\Support\Facades\DB;
use Exception;

class NdrService
{
    protected DrsService $drsService;
    protected SystemSettingService $settingService;

    public function __construct(DrsService $drsService, SystemSettingService $settingService)
    {
        $this->drsService = $drsService;
        $this->settingService = $settingService;
    }

    /**
     * @throws Exception
     */
    public function logNdr(Shipment $shipment, array $data): Ndr
    {
        return DB::transaction(function () use ($shipment, $data) {
            // 1. Enforce ONE active NDR rule
            $hasActiveNdr = Ndr::where('shipment_id', $shipment->id)
                ->whereIn('status', [NdrStatus::OPEN, NdrStatus::PENDING_CUSTOMER_RESPONSE])
                ->exists();

            if ($hasActiveNdr) {
                throw new Exception('Shipment already has an active NDR.');
            }

            // 2. Reason Snapshot
            $reason = LkpNdrReason::findOrFail($data['reason_id']);
            
            // 3. Create NDR Record
            $ndr = Ndr::create([
                'shipment_id' => $shipment->id,
                'delivery_run_sheet_id' => $shipment->deliveryRunSheets()->latest()->first()?->id,
                'driver_id' => auth()->id() ?? $shipment->assigned_driver_id,
                'reason_id' => $reason->id,
                'remarks' => $data['remarks'] ?? null,
                'status' => NdrStatus::OPEN,
                'reason_code_snapshot' => $reason->code,
                'reason_name_snapshot' => $reason->name,
                'customer_visible' => false,
            ]);

            // 4. Update Shipment Counters and Status
            $ndrStatus = LkpStatus::firstOrCreate(['code' => ShipmentStatus::NDR->value], ['name' => 'Non-Delivery Report', 'type' => 'SHIPMENT']);
            
            $shipment->update([
                'status_id' => $ndrStatus->id,
                'delivery_attempts' => $shipment->delivery_attempts + 1,
                'last_attempt_at' => now(),
            ]);

            // 5. Update DRS Metrics
            if ($ndr->delivery_run_sheet_id) {
                $drs = $ndr->deliveryRunSheet;
                if ($drs) {
                    $drs->increment('undelivered_count');
                    $drs->decrement('pending_count');
                }
            }

            // 6. Write EXACT Tracking History
            $this->addTracking($shipment, $ndrStatus->id, "NDR Created - {$reason->name}");

            // 7. Dispatch Event
            event(new NdrCreated($ndr));

            return $ndr;
        });
    }

    /**
     * @throws Exception
     */
    public function resolveNdr(Ndr $ndr, NdrAction $action, array $data): Ndr
    {
        return DB::transaction(function () use ($ndr, $action, $data) {
            $shipment = $ndr->shipment;
            
            $updates = [
                'action_taken' => $action,
                'action_remarks' => $data['action_remarks'] ?? null,
                'resolved_by' => auth()->id(),
                'status' => NdrStatus::RESOLVED,
            ];

            // Configuration for Limits
            $maxAttempts = (int) $this->settingService->getSetting('max_delivery_attempts', 3);

            $trackingMessage = '';
            $newShipmentStatus = null;

            switch ($action) {
                case NdrAction::REATTEMPT:
                    if ($shipment->delivery_attempts >= $maxAttempts) {
                        if (empty($data['override_reason'])) {
                            throw new Exception('Override reason is required when attempts exceed maximum limit.');
                        }
                        $updates['override_attempt_limit'] = true;
                        $updates['override_reason'] = $data['override_reason'];
                        $updates['override_by'] = auth()->id();
                        $updates['override_at'] = now();
                    }
                    $trackingMessage = 'NDR Resolved - Reattempt Scheduled';
                    $newShipmentStatus = ShipmentStatus::READY_FOR_DELIVERY;
                    break;

                case NdrAction::ADDRESS_CORRECTION:
                    if (isset($data['receiver_address'])) {
                        $shipment->update(['receiver_address' => $data['receiver_address']]);
                    }
                    $trackingMessage = 'NDR Resolved - Address Corrected';
                    $newShipmentStatus = ShipmentStatus::READY_FOR_DELIVERY;
                    break;

                case NdrAction::HOLD:
                    $updates['status'] = NdrStatus::PENDING_CUSTOMER_RESPONSE;
                    $trackingMessage = 'NDR Placed on Hold';
                    // Shipment status remains NDR
                    break;

                case NdrAction::RTO:
                    if (empty($data['rto_reason'])) {
                        throw new Exception('RTO reason is required.');
                    }
                    $updates['status'] = NdrStatus::CONVERTED_TO_RTO;
                    $updates['converted_to_rto_at'] = now();
                    $updates['converted_to_rto_by'] = auth()->id();
                    $updates['rto_reason'] = $data['rto_reason'];
                    
                    $trackingMessage = 'NDR Converted To RTO';
                    $newShipmentStatus = ShipmentStatus::RTO;
                    break;
            }

            $ndr->update($updates);

            if ($newShipmentStatus) {
                $statusRecord = LkpStatus::firstOrCreate(
                    ['code' => $newShipmentStatus->value], 
                    ['name' => ucwords(strtolower(str_replace('_', ' ', $newShipmentStatus->name))), 'type' => 'SHIPMENT']
                );
                
                $shipment->update(['status_id' => $statusRecord->id]);
                
                if ($ndr->delivery_run_sheet_id) {
                    $drs = $ndr->deliveryRunSheet;
                    if ($drs) {
                        if ($newShipmentStatus === ShipmentStatus::READY_FOR_DELIVERY) {
                            $drs->decrement('undelivered_count');
                            $drs->increment('pending_count');
                        } elseif ($newShipmentStatus === ShipmentStatus::RTO) {
                            $drs->decrement('undelivered_count');
                            $drs->increment('rto_count');
                        } else {
                            $this->drsService->recalculateMetrics($drs);
                        }
                    }
                }
            } else {
                $statusRecord = $shipment->status;
            }

            $this->addTracking($shipment, $statusRecord->id, $trackingMessage);

            event(new NdrResolved($ndr));

            return $ndr;
        });
    }

    protected function addTracking(Shipment $shipment, string $statusId, string $remarks): void
    {
        TrackingHistory::create([
            'shipment_id' => $shipment->id,
            'status_id' => $statusId,
            'location' => 'System', // Generic unless we capture branch context
            'remarks' => $remarks,
            'updated_by' => auth()->id(),
        ]);
    }
}
