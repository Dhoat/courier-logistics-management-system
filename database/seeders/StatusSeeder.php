<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LkpStatus;

class StatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            // Shipment statuses
            ['type' => 'SHIPMENT_STATUS', 'code' => 'BOOKED', 'name' => 'Booked', 'description' => 'Shipment booked'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'MANIFESTED', 'name' => 'Manifested', 'description' => 'Added to manifest'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'BAGGED', 'name' => 'Bagged', 'description' => 'Bagged'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'IN_TRANSIT', 'name' => 'In Transit', 'description' => 'Currently on the move'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'OOD', 'name' => 'Out For Delivery', 'description' => 'Out for delivery'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'DELIVERED', 'name' => 'Delivered', 'description' => 'Successfully delivered'],
            
            // Manifest statuses
            ['type' => 'MANIFEST_STATUS', 'code' => 'DRAFT', 'name' => 'Draft', 'description' => 'Draft manifest'],
            ['type' => 'MANIFEST_STATUS', 'code' => 'SEALED', 'name' => 'Sealed', 'description' => 'Manifest sealed'],
            ['type' => 'MANIFEST_STATUS', 'code' => 'DISPATCHED', 'name' => 'Dispatched', 'description' => 'Manifest dispatched'],
            ['type' => 'MANIFEST_STATUS', 'code' => 'RECEIVED', 'name' => 'Received', 'description' => 'Manifest received'],
            ['type' => 'MANIFEST_STATUS', 'code' => 'CANCELLED', 'name' => 'Cancelled', 'description' => 'Manifest cancelled'],
            ['type' => 'MANIFEST_STATUS', 'code' => 'MANIFEST_OPEN', 'name' => 'Manifest Open', 'description' => 'Manifest open'],
            ['type' => 'MANIFEST_STATUS', 'code' => 'MANIFEST_SEALED', 'name' => 'Manifest Sealed', 'description' => 'Manifest sealed'],
            ['type' => 'MANIFEST_STATUS', 'code' => 'MANIFEST_DISPATCHED', 'name' => 'Manifest Dispatched', 'description' => 'Manifest dispatched'],
            ['type' => 'MANIFEST_STATUS', 'code' => 'MANIFEST_RECEIVED', 'name' => 'Manifest Received', 'description' => 'Manifest received'],
            ['type' => 'MANIFEST_STATUS', 'code' => 'MANIFEST_CANCELLED', 'name' => 'Manifest Cancelled', 'description' => 'Manifest cancelled'],

            // Bag statuses
            ['type' => 'BAG_STATUS', 'code' => 'OPEN', 'name' => 'Open', 'description' => 'Open Bag'],
            ['type' => 'BAG_STATUS', 'code' => 'SEALED', 'name' => 'Sealed', 'description' => 'Bag sealed'],
            ['type' => 'BAG_STATUS', 'code' => 'DISPATCHED', 'name' => 'Dispatched', 'description' => 'Bag dispatched'],
            ['type' => 'BAG_STATUS', 'code' => 'RECEIVED', 'name' => 'Received', 'description' => 'Bag received'],
            ['type' => 'BAG_STATUS', 'code' => 'CANCELLED', 'name' => 'Cancelled', 'description' => 'Bag cancelled'],

            // Invoice statuses
            ['type' => 'INVOICE_STATUS', 'code' => 'UNPAID', 'name' => 'Unpaid', 'description' => 'Invoice unpaid'],
            ['type' => 'INVOICE_STATUS', 'code' => 'PAID', 'name' => 'Paid', 'description' => 'Invoice paid'],
        ];

        foreach ($statuses as $status) {
            LkpStatus::updateOrCreate(
                ['code' => $status['code'], 'type' => $status['type']], 
                ['name' => $status['name'], 'description' => $status['description']]
            );
        }
    }
}
