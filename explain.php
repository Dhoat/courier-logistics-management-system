<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$query = App\Models\Shipment::with(['status', 'customer', 'originBranch', 'destinationBranch', 'assignedDriver', 'sender'])->toSql();
echo "Optimized Query:\n$query\n";
