<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\LkpServiceType;
use App\Models\Zone;
use App\Models\RateCard;
use App\Models\RateCardSurcharge;
use App\Services\RateCardService;
use App\Models\Shipment;
use Illuminate\Support\Facades\DB;

echo "--- DEMONSTRATION OF RATE CARD ENGINE ---\n\n";

$serviceType = LkpServiceType::firstOrCreate(['code' => 'DEMO', 'name' => 'Demo Express']);
$zoneOrigin = Zone::firstOrCreate(['code' => 'Z-ORG-' . rand(100, 999), 'name' => 'Zone Origin ' . rand(100, 999)]);
$zoneDest = Zone::firstOrCreate(['code' => 'Z-DST-' . rand(100, 999), 'name' => 'Zone Destination ' . rand(100, 999)]);

echo "1. Creating Rate Card & Surcharge...\n";
$rateCard = RateCard::create([
    'service_type_id' => $serviceType->id,
    'origin_zone_id' => $zoneOrigin->id,
    'destination_zone_id' => $zoneDest->id,
    'weight_slab_min' => 0,
    'weight_slab_max' => 10,
    'base_rate' => 150.00,
    'additional_weight_rate' => 25.00,
    'is_active' => true,
]);

RateCardSurcharge::create([
    'rate_card_id' => $rateCard->id,
    'type' => 'COD',
    'value_type' => 'PERCENTAGE',
    'value' => 2.5, // 2.5%
    'min_charge' => 50.0,
    'max_charge' => 500.0,
]);

echo "-> Rate Card created: ID {$rateCard->id}\n";
echo "-> Base Rate: 150.00, Addl Weight: 25.00, Surcharge: 2.5% COD (Min 50, Max 500)\n\n";

echo "2. Rate Calculation via Service (Simulating API request)...\n";
$service = app(RateCardService::class);
// 15kg actual, 5kg volumetric, COD 3000
$calculation = $service->calculateTotalCharges($rateCard, 15.0, 5.0, ['COD'], 3000);

echo json_encode($calculation, JSON_PRETTY_PRINT) . "\n\n";

echo "3. Shipment Charge Persistence...\n";
$shipment = Shipment::first();
if ($shipment) {
    $shipment->update([
        'rate_card_id' => $rateCard->id,
        'calculated_freight' => $calculation['breakdown']['base_freight'],
        'cod_surcharge' => $calculation['breakdown']['cod_surcharge'],
        'total_charges' => $calculation['total_charges'],
    ]);
    $shipment->refresh();
    echo "-> Shipment ID {$shipment->id} updated with charges:\n";
    echo "   Freight: {$shipment->calculated_freight}, COD: {$shipment->cod_surcharge}, Total: {$shipment->total_charges}\n\n";
}

echo "4. Activity Log Creation...\n";
$log = DB::table('activity_log')->where('subject_type', RateCard::class)->orderBy('created_at', 'desc')->first();
if ($log) {
    echo "-> Found Activity Log for Rate Card creation:\n";
    echo "   Description: {$log->description}\n";
    echo "   Properties: {$log->properties}\n";
}

echo "\n--- DEMONSTRATION COMPLETE ---\n";
