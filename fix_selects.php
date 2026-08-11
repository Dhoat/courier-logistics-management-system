<?php

$dir = __DIR__ . '/app/Filament/Resources';
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));

$mappings = [
    'customer_id' => [
        'placeholder' => 'Search customer by phone, name or email',
        'searchable' => "['mobile', 'id', 'name', 'email']",
        'preload' => false,
    ],
    'sender_id' => [
        'placeholder' => 'Search customer by phone, name or email',
        'searchable' => "['mobile', 'id', 'name', 'email']",
        'preload' => false,
    ],
    'branch_id' => [
        'placeholder' => 'Search branch...',
        'searchable' => "['name', 'code']",
        'preload' => true,
    ],
    'origin_branch_id' => [
        'placeholder' => 'Search origin branch...',
        'searchable' => "['name', 'code']",
        'preload' => true,
    ],
    'destination_branch_id' => [
        'placeholder' => 'Search destination branch...',
        'searchable' => "['name', 'code']",
        'preload' => true,
    ],
    'driver_id' => [
        'placeholder' => 'Search driver...',
        'searchable' => "['name', 'mobile']",
        'preload' => false,
    ],
    'assigned_driver_id' => [
        'placeholder' => 'Search driver...',
        'searchable' => "['name', 'mobile']",
        'preload' => false,
    ],
    'delivered_by' => [
        'placeholder' => 'Search driver...',
        'searchable' => "['name', 'mobile']",
        'preload' => false,
    ],
    'parcel_type_id' => [
        'placeholder' => 'Search parcel type...',
        'searchable' => "['name', 'code', 'description']",
        'preload' => true,
    ],
    'status_id' => [
        'placeholder' => 'Select status...',
        'searchable' => "['name']",
        'preload' => true,
    ],
    'city_id' => [
        'placeholder' => 'Search city...',
        'searchable' => "['name']",
        'preload' => true,
    ],
    'hub_id' => [
        'placeholder' => 'Search hub...',
        'searchable' => "['name', 'code']",
        'preload' => true,
    ],
    'source_hub_id' => [
        'placeholder' => 'Search origin hub...',
        'searchable' => "['name', 'code']",
        'preload' => true,
    ],
    'destination_hub_id' => [
        'placeholder' => 'Search destination hub...',
        'searchable' => "['name', 'code']",
        'preload' => true,
    ],
    'zone_id' => [
        'placeholder' => 'Select zone...',
        'searchable' => "['name']",
        'preload' => true,
    ],
    'origin_zone_id' => [
        'placeholder' => 'Select origin zone...',
        'searchable' => "['name']",
        'preload' => true,
    ],
    'destination_zone_id' => [
        'placeholder' => 'Select destination zone...',
        'searchable' => "['name']",
        'preload' => true,
    ],
    'service_type_id' => [
        'placeholder' => 'Select service type...',
        'searchable' => "['name']",
        'preload' => true,
    ],
    'shipment_id' => [
        'placeholder' => 'Search shipment (AWB)...',
        'searchable' => "['awb_number']",
        'preload' => false,
    ],
];

foreach ($iterator as $file) {
    if ($file->isDir() || $file->getExtension() !== 'php') continue;

    $content = file_get_contents($file->getPathname());
    $originalContent = $content;

    // We'll use regex to inject the methods into the Select::make() chain.
    // However, regex can be tricky with nested parentheses. Let's do it carefully.
    
    foreach ($mappings as $field => $rules) {
        $placeholder = $rules['placeholder'];
        $searchable = $rules['searchable'] ? "->searchable({$rules['searchable']})" : "->searchable()";
        $preload = $rules['preload'] ? "->preload()" : "";

        // Find: Select::make('field_name')
        // We'll replace it with Select::make('field_name')->placeholder('...')->selectablePlaceholder(false)->optionsLimit(20)...
        
        // Find: Select::make('field_name') optionally preceded by Forms\Components\
        // We'll use a regex that captures the prefix so we can restore it.
        
        $pattern = "/(Forms\\\\Components\\\\Select::make|Select::make)\('{$field}'\)/";
        
        $replacement = "$1('{$field}')\n                    ->placeholder('{$placeholder}')\n                    ->selectablePlaceholder(false)\n                    {$searchable}\n                    ->optionsLimit(20)\n                    {$preload}";
        
        $content = preg_replace($pattern, $replacement, $content);
        // Replace non-fqcn if it wasn't matched by the first one (only if Forms\Components\ was not present)
        // Wait, to avoid double replacement, we should be careful.
    }
    
    // Also handle generic selects that are not in the mapping.
    // Skip this to not break sender_type, delivery_proof_type, action_taken, type, value_type etc.
    
    if ($content !== $originalContent) {
        file_put_contents($file->getPathname(), $content);
        echo "Modified: " . $file->getPathname() . "\n";
    }
}
echo "Done.\n";
