<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LkpStatus;

class LkpStatusesSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            // Shipment statuses
            ['type' => 'SHIPMENT_STATUS', 'code' => 'PENDING', 'name' => 'Pending', 'description' => 'Shipment pending'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'BOOKED', 'name' => 'Booked', 'description' => 'Shipment booked'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'PICKUP_ASSIGNED', 'name' => 'Pickup Assigned', 'description' => 'Pickup assigned to driver'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'PICKED_UP', 'name' => 'Picked Up', 'description' => 'Shipment picked up'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'MANIFESTED', 'name' => 'Manifested', 'description' => 'Added to manifest'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'BAGGED', 'name' => 'Bagged', 'description' => 'Bagged'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'IN_TRANSIT', 'name' => 'In Transit', 'description' => 'Currently on the move'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'ARRIVED_AT_DESTINATION', 'name' => 'Arrived at Destination', 'description' => 'Arrived at destination branch'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'OUT_FOR_DELIVERY', 'name' => 'Out For Delivery', 'description' => 'Out for delivery'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'OOD', 'name' => 'Out For Delivery', 'description' => 'Out for delivery'], // Keep both for backward compatibility
            ['type' => 'SHIPMENT_STATUS', 'code' => 'DELIVERED', 'name' => 'Delivered', 'description' => 'Successfully delivered'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'NDR', 'name' => 'Non-Delivery Report', 'description' => 'Non-delivery report logged'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'RTO', 'name' => 'Returned to Origin', 'description' => 'Returned to origin'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'RTO_IN_TRANSIT', 'name' => 'RTO In Transit', 'description' => 'RTO in transit'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'RTO_DELIVERED', 'name' => 'RTO Delivered', 'description' => 'RTO delivered to sender'],
            ['type' => 'SHIPMENT_STATUS', 'code' => 'CANCELLED', 'name' => 'Cancelled', 'description' => 'Shipment cancelled'],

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

            // DRS statuses
            ['type' => 'DRS_STATUS', 'code' => 'OPEN', 'name' => 'Open', 'description' => 'Open DRS'],
            ['type' => 'DRS_STATUS', 'code' => 'DISPATCHED', 'name' => 'Dispatched', 'description' => 'DRS dispatched'],
            ['type' => 'DRS_STATUS', 'code' => 'COMPLETED', 'name' => 'Completed', 'description' => 'DRS completed'],
            ['type' => 'DRS_STATUS', 'code' => 'CANCELLED', 'name' => 'Cancelled', 'description' => 'DRS cancelled'],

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
