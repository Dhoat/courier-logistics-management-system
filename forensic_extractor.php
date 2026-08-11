<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

function getModels() {
    $models = [];
    foreach (glob(app_path('Models/*.php')) as $file) {
        $className = 'App\\Models\\' . basename($file, '.php');
        if (class_exists($className)) {
            $reflector = new ReflectionClass($className);
            $methods = [];
            foreach ($reflector->getMethods() as $method) {
                if ($method->class === $className) {
                    $methods[] = $method->getName();
                }
            }
            $models[$className] = [
                'table' => (new $className)->getTable(),
                'methods' => $methods
            ];
        }
    }
    return $models;
}

function getServices() {
    $services = [];
    foreach (glob(app_path('Services/*.php')) as $file) {
        $className = 'App\\Services\\' . basename($file, '.php');
        if (class_exists($className)) {
            $reflector = new ReflectionClass($className);
            $methods = [];
            foreach ($reflector->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->class === $className) {
                    $methods[] = $method->getName();
                }
            }
            $services[$className] = [
                'methods' => $methods
            ];
        }
    }
    return $services;
}

function searchCode($dir, $pattern) {
    $results = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $content = file_get_contents($file->getPathname());
            if (preg_match_all($pattern, $content, $matches)) {
                $results[$file->getPathname()] = count($matches[0]);
            }
        }
    }
    return $results;
}

$report = [
    'models' => getModels(),
    'services' => getServices(),
    'transactions' => searchCode(app_path('Services'), '/DB::transaction/'),
    'lock_for_update' => searchCode(app_path('Services'), '/lockForUpdate/'),
    'creates' => searchCode(app_path('Services'), '/->create\(|::create\(/'),
    'updates' => searchCode(app_path('Services'), '/->update\(/'),
    'deletes' => searchCode(app_path('Services'), '/->delete\(/'),
    'idempotency' => searchCode(app_path('Services'), '/request_id/'),
];

file_put_contents('forensic_dump.json', json_encode($report, JSON_PRETTY_PRINT));
echo "Forensic dump complete.";
