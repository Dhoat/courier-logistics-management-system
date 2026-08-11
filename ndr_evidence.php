<?php

use App\Models\Shipment;
use App\Models\Ndr;
use App\Models\LkpNdrReason;
use App\Models\User;
use App\Services\NdrService;
use App\Enums\NdrAction;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$ndrService = app(NdrService::class);
$driver = User::role('Delivery Staff')->first() ?? User::factory()->create()->assignRole('Delivery Staff');
$support = User::role('Customer Support')->first() ?? User::factory()->create()->assignRole('Customer Support');

auth()->login($driver);

$reason = LkpNdrReason::first() ?? LkpNdrReason::factory()->create();

// Create shipments for different scenarios
$shipments = Shipment::inRandomOrder()->limit(5)->get();
if ($shipments->count() < 5) {
    $shipments = Shipment::factory(5)->create();
}

// A. NDR Creation
$shipmentA = $shipments[0];
$ndrA = $ndrService->logNdr($shipmentA, ['reason_id' => $reason->id, 'remarks' => 'test creation']);
$shipmentA->refresh();

// B. REATTEMPT
$shipmentB = $shipments[1];
$ndrB = $ndrService->logNdr($shipmentB, ['reason_id' => $reason->id]);
$beforeStateB = ['ndr_status' => $ndrB->status, 'shipment_status' => $shipmentB->fresh()->status->code];
auth()->login($support);
$ndrB_resolved = $ndrService->resolveNdr($ndrB, NdrAction::REATTEMPT, []);
$afterStateB = ['ndr_status' => $ndrB_resolved->fresh()->status, 'shipment_status' => $shipmentB->fresh()->status->code];

// C. HOLD
auth()->login($driver);
$shipmentC = $shipments[2];
$ndrC = $ndrService->logNdr($shipmentC, ['reason_id' => $reason->id]);
$beforeStateC = ['ndr_status' => $ndrC->status];
auth()->login($support);
$ndrC_resolved = $ndrService->resolveNdr($ndrC, NdrAction::HOLD, []);
$afterStateC = ['ndr_status' => $ndrC_resolved->fresh()->status];

// D. ADDRESS_CORRECTION
auth()->login($driver);
$shipmentD = $shipments[3];
$ndrD = $ndrService->logNdr($shipmentD, ['reason_id' => $reason->id]);
$beforeStateD = ['receiver_address' => $shipmentD->receiver_address, 'shipment_status' => $shipmentD->fresh()->status->code];
auth()->login($support);
$ndrD_resolved = $ndrService->resolveNdr($ndrD, NdrAction::ADDRESS_CORRECTION, ['receiver_address' => '123 New Valid Address']);
$afterStateD = ['receiver_address' => $shipmentD->fresh()->receiver_address, 'shipment_status' => $shipmentD->fresh()->status->code];

// E. Override Audit
auth()->login($driver);
$shipmentE = clone $shipments[4]; // we will just manipulate delivery_attempts
$shipmentE->delivery_attempts = 3;
$shipmentE->save();
$ndrE = $ndrService->logNdr($shipmentE, ['reason_id' => $reason->id]);
auth()->login($support);
$ndrE_resolved = $ndrService->resolveNdr($ndrE, NdrAction::REATTEMPT, ['override_reason' => 'Manager approval #991']);

// F. RTO Conversion Audit
auth()->login($driver);
// Reuse shipmentC which is on HOLD
$ndrC_rto = clone $ndrC_resolved;
auth()->login($support);
$ndrC_final = $ndrService->resolveNdr($ndrC_rto, NdrAction::RTO, ['rto_reason' => 'Customer refused to pay customs']);

echo json_encode([
    'A' => [
        'shipment_id' => $ndrA->shipment_id,
        'reason_snapshot' => $ndrA->reason_code_snapshot . ' - ' . $ndrA->reason_name_snapshot,
        'status' => $ndrA->status->value,
        'delivery_attempts' => $shipmentA->delivery_attempts,
    ],
    'B' => [
        'before' => $beforeStateB,
        'after' => $afterStateB,
    ],
    'C' => [
        'before' => $beforeStateC,
        'after' => $afterStateC,
    ],
    'D' => [
        'before' => $beforeStateD,
        'after' => $afterStateD,
    ],
    'E' => [
        'override_attempt_limit' => $ndrE_resolved->override_attempt_limit,
        'override_reason' => $ndrE_resolved->override_reason,
        'override_by' => User::find($ndrE_resolved->override_by)->name ?? $ndrE_resolved->override_by,
        'override_at' => $ndrE_resolved->override_at,
    ],
    'F' => [
        'converted_to_rto_at' => $ndrC_final->converted_to_rto_at,
        'converted_to_rto_by' => User::find($ndrC_final->converted_to_rto_by)->name ?? $ndrC_final->converted_to_rto_by,
        'rto_reason' => $ndrC_final->rto_reason,
    ]
], JSON_PRETTY_PRINT);
