<?php
$files = [
    'app/Filament/Resources/BagResource.php' => 'BAG_STATUS',
    'app/Filament/Resources/BranchResource.php' => 'BRANCH_STATUS',
    'app/Filament/Resources/HubResource.php' => 'HUB_STATUS',
    'app/Filament/Resources/InvoiceResource.php' => 'FINANCE_STATUS',
    'app/Filament/Resources/ManifestResource.php' => 'MANIFEST_STATUS',
    'app/Filament/Resources/ShipmentResource.php' => 'SHIPMENT_STATUS',
    'app/Filament/Resources/TrackingHistoryResource.php' => 'SHIPMENT_STATUS',
    'app/Filament/Resources/CityResource/RelationManagers/BranchesRelationManager.php' => 'BRANCH_STATUS',
    'app/Filament/Resources/CityResource/RelationManagers/HubsRelationManager.php' => 'HUB_STATUS',
    'app/Filament/Resources/ShipmentResource/RelationManagers/TrackingHistoriesRelationManager.php' => 'SHIPMENT_STATUS',
];

foreach ($files as $file => $type) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        $content = file_get_contents($path);
        
        // This handles standard ->relationship('status', 'name')
        // Replacing it with ->relationship('status', 'name', fn ($query) => $query->where('type', 'TYPE'))
        $content = preg_replace(
            "/(->relationship\('status',\s*'name')\)/",
            "$1, fn (\$query) => \$query->where('type', '$type'))",
            $content
        );

        file_put_contents($path, $content);
        echo "Updated $file\n";
    } else {
        echo "Missing $file\n";
    }
}
