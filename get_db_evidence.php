<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$s = app(App\Services\DrsService::class); 
$d = $s->createDrs([
    'driver_id' => App\Models\User::role('Delivery Staff')->first()->id, 
    'branch_id' => App\Models\Branch::first()->id, 
    'vehicle_number'=>'V1'
]);

$status = \App\Models\LkpStatus::firstOrCreate(['code' => 'READY_FOR_DELIVERY'], ['name' => 'Ready For Delivery', 'type' => 'GENERAL']);
$shipment = \App\Models\Shipment::first();
$shipment->update(['status_id' => $status->id]);

$s->assignShipments($d, [['shipment_id' => $shipment->id]]); 
$s->dispatchDrs($d); 

echo "DRS Count: " . \App\Models\DeliveryRunSheet::count() . "\n";
echo "DrsShipment Count: " . \Illuminate\Support\Facades\DB::table('drs_shipments')->count() . "\n";
echo "Sample Dispatched DRS Record:\n";
print_r($d->fresh()->only([
    'drs_number', 'status', 'driver_id', 'branch_id',
    'total_shipments', 'delivered_count', 'undelivered_count',
    'rto_count', 'pending_count'
]));
