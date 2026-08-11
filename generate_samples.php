<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Shipment;
use App\Models\Manifest;
use App\Models\Bag;
use App\Services\LabelGenerationService;

$service = app(LabelGenerationService::class);
$artifactDir = "C:/Users/mohdi/.gemini/antigravity/brain/c7b64dd2-7a1a-435a-a476-af7cce9f449d/scratch/";

if (!is_dir($artifactDir)) {
    mkdir($artifactDir, 0777, true);
}

// Ensure we have some test data
$shipment = Shipment::first() ?? Shipment::factory()->create(['awb_number' => 'AWB-DEMO-123', 'cod_amount' => 500.00]);
$manifest = Manifest::first() ?? Manifest::factory()->create(['manifest_number' => 'MNF-DEMO-123']);
$bag = Bag::first() ?? Bag::factory()->create(['bag_number' => 'BAG-DEMO-123']);

echo "Generating AWB Label...\n";
$pdf = $service->generateLabel($shipment, '4x6');
file_put_contents($artifactDir . 'sample_awb_label.pdf', $pdf->output());

echo "Generating Manifest Label...\n";
$pdf = $service->generateLabel($manifest, '4x6');
file_put_contents($artifactDir . 'sample_manifest_label.pdf', $pdf->output());

echo "Generating Bag Label...\n";
$pdf = $service->generateLabel($bag, '4x6');
file_put_contents($artifactDir . 'sample_bag_label.pdf', $pdf->output());

echo "Generating Bulk AWB Labels...\n";
$shipments = Shipment::take(2)->get();
$pdf = $service->generateBulkLabels($shipments, '4x6');
file_put_contents($artifactDir . 'sample_bulk_awb_labels.pdf', $pdf->output());

echo "Done.\n";
