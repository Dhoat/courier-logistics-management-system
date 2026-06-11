<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Customer;
use App\Models\Shipment;
use App\Models\TrackingHistory;
use App\Models\Manifest;
use App\Models\Bag;
use App\Models\Invoice;
use App\Models\Branch;
use App\Models\Hub;
use App\Models\LkpStatus;
use App\Models\LkpParcelType;
use App\Models\User;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Generate 50 Customers
        $customers = Customer::factory()->count(50)->create();
        
        $branches = Branch::all();
        $hubs = Hub::all();
        $parcelTypes = LkpParcelType::all();
        $statuses = LkpStatus::all();
        $drivers = User::role('Delivery Staff')->get();
        $admin = User::first();

        if ($branches->isEmpty() || $hubs->isEmpty() || $parcelTypes->isEmpty() || $statuses->isEmpty()) {
            return;
        }

        // 2. Generate 500 Shipments
        $shipments = [];
        for ($i = 0; $i < 500; $i++) {
            $shipments[] = Shipment::factory()->create([
                'sender_id' => $customers->random()->id,
                'origin_branch_id' => $branches->random()->id,
                'destination_branch_id' => $branches->random()->id,
                'origin_hub_id' => $hubs->random()->id,
                'destination_hub_id' => $hubs->random()->id,
                'parcel_type_id' => $parcelTypes->random()->id,
                'status_id' => $statuses->random()->id,
                'assigned_driver_id' => $drivers->isNotEmpty() ? $drivers->random()->id : null,
            ]);
        }

        $shipmentsCollection = collect($shipments);

        // 3. Generate 1000 Tracking Records
        for ($i = 0; $i < 1000; $i++) {
            TrackingHistory::factory()->create([
                'shipment_id' => $shipmentsCollection->random()->id,
                'status_id' => $statuses->random()->id,
                'updated_by' => $admin->id,
            ]);
        }

        // 4. Generate 20 Manifests
        for ($i = 0; $i < 20; $i++) {
            Manifest::factory()->create([
                'source_type' => 'App\Models\Hub',
                'source_id' => $hubs->random()->id,
                'destination_type' => 'App\Models\Hub',
                'destination_id' => $hubs->random()->id,
                'status_id' => $statuses->random()->id,
                'created_by' => $admin->id,
            ]);
        }

        // 5. Generate 20 Bags
        for ($i = 0; $i < 20; $i++) {
            Bag::factory()->create([
                'source_hub_id' => $hubs->random()->id,
                'destination_hub_id' => $hubs->random()->id,
                'status_id' => $statuses->random()->id,
            ]);
        }

        // 6. Generate 50 Invoices
        for ($i = 0; $i < 50; $i++) {
            Invoice::factory()->create([
                'customer_id' => $customers->random()->id,
                'status_id' => $statuses->where('code', 'UNPAID')->first()->id ?? $statuses->random()->id,
            ]);
        }
    }
}
