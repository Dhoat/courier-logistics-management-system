<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$output = [];

// Models
$modelsPath = app_path('Models');
$models = [];
foreach (glob($modelsPath . '/*.php') as $file) {
    $models[] = basename($file, '.php');
}
$output['models'] = $models;

// Services
$servicesPath = app_path('Services');
$services = [];
if (is_dir($servicesPath)) {
    foreach (glob($servicesPath . '/*.php') as $file) {
        $services[] = basename($file, '.php');
    }
}
$output['services'] = $services;

// Policies
$policiesPath = app_path('Policies');
$policies = [];
if (is_dir($policiesPath)) {
    foreach (glob($policiesPath . '/*.php') as $file) {
        $policies[] = basename($file, '.php');
    }
}
$output['policies'] = $policies;

// Resources
$resourcesPath = app_path('Http/Resources');
$resources = [];
if (is_dir($resourcesPath)) {
    foreach (glob($resourcesPath . '/*.php') as $file) {
        $resources[] = basename($file, '.php');
    }
}
$output['resources'] = $resources;

// Concurrency Checks
$concurrencyCount = 0;
$idempotencyCount = 0;
$directory = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path()));
foreach ($directory as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        $concurrencyCount += substr_count($content, 'lockForUpdate');
        $concurrencyCount += substr_count($content, 'DB::transaction');
        $idempotencyCount += substr_count($content, 'request_id');
        $idempotencyCount += substr_count($content, 'idempotency_key');
    }
}
$output['concurrency_usages'] = $concurrencyCount;
$output['idempotency_usages'] = $idempotencyCount;

file_put_contents('audit_dump.json', json_encode($output, JSON_PRETTY_PRINT));
echo "Dump generated.";
