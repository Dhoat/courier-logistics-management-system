<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Shipment;
use App\Models\LkpStatus;
use App\Models\User;
use App\Models\Branch;
use App\Services\DrsService;
use App\Services\LabelGenerationService;

$admin = User::first();
\Illuminate\Support\Facades\Auth::login($admin);

$service = app(DrsService::class);
$driver = User::role('Delivery Staff')->first() ?? User::factory()->create()->assignRole('Delivery Staff');
$branch = Branch::first();

// Create DRS
$drs = $service->createDrs([
    'driver_id' => $driver->id,
    'branch_id' => $branch->id,
    'vehicle_number' => 'TEST-1234'
]);

// Find 10 shipments
$status = LkpStatus::firstOrCreate(['code' => 'READY_FOR_DELIVERY'], ['name' => 'Ready For Delivery', 'type' => 'GENERAL']);
$shipments = Shipment::limit(10)->get();
foreach($shipments as $s) {
    $s->update(['status_id' => $status->id]);
}

// Assign Shipments
$payload = [];
$seq = 1;
foreach($shipments as $s) {
    $payload[] = ['shipment_id' => $s->id, 'sequence_number' => $seq++];
}
$service->assignShipments($drs, $payload);

// Dispatch
$service->dispatchDrs($drs);

// Deliver 5
$deliveredStatus = LkpStatus::firstOrCreate(['code' => 'DELIVERED'], ['name' => 'Delivered', 'type' => 'GENERAL']);
foreach($shipments->take(5) as $s) {
    $s->update(['status_id' => $deliveredStatus->id]);
}

try {
    $service->closeDrs($drs);
    echo "ERROR: Should not be able to close\n";
} catch (\Exception $e) {
    echo "SUCCESS: Caught exception: " . $e->getMessage() . "\n";
}

// Resolve remaining
$rtoStatus = LkpStatus::firstOrCreate(['code' => 'RTO'], ['name' => 'RTO', 'type' => 'GENERAL']);
foreach($shipments->skip(5) as $s) {
    $s->update(['status_id' => $rtoStatus->id]);
}

$service->closeDrs($drs);
echo "SUCCESS: DRS Closed successfully. Metrics updated.\n";
echo "Total: {$drs->total_shipments}, Delivered: {$drs->delivered_count}, RTO: {$drs->rto_count}, Pending: {$drs->pending_count}\n";

// Generate PDF
$labelService = app(LabelGenerationService::class);
$pdf = $labelService->generateLabel($drs, 'A4');
$path = 'C:/Users/mohdi/.gemini/antigravity/brain/c7b64dd2-7a1a-435a-a476-af7cce9f449d/scratch/sample_drs.pdf';
file_put_contents($path, $pdf->output());
echo "PDF generated at $path\n";
