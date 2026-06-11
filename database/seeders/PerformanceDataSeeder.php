<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Customer;
use App\Models\Shipment;
use App\Models\TrackingHistory;
use App\Models\Branch;
use App\Models\Hub;
use App\Models\LkpStatus;
use App\Models\LkpParcelType;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PerformanceDataSeeder extends Seeder
{
    public function run(): void
    {
        // Use chunks to avoid memory exhaustion during performance seeding
        $customers = Customer::factory()->count(100)->create();
        $branches = Branch::all();
        $hubs = Hub::all();
        $parcelTypes = LkpParcelType::all();
        $statuses = LkpStatus::all();
        
        $branchIds = $branches->pluck('id')->toArray();
        $hubIds = $hubs->pluck('id')->toArray();
        $customerIds = $customers->pluck('id')->toArray();
        $parcelTypeIds = $parcelTypes->pluck('id')->toArray();
        $statusIds = $statuses->pluck('id')->toArray();

        // 5000 Shipments
        $shipmentsCount = 5000;
        $chunkSize = 500;
        
        for ($i = 0; $i < ($shipmentsCount / $chunkSize); $i++) {
            $data = [];
            for ($j = 0; $j < $chunkSize; $j++) {
                $data[] = [
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'awb_number' => 'AWBPERF' . fake()->unique()->numerify('##########'),
                    'shipment_date' => fake()->date(),
                    'sender_id' => fake()->randomElement($customerIds),
                    'receiver_name' => fake()->name(),
                    'receiver_phone' => fake()->phoneNumber(),
                    'receiver_address' => fake()->address(),
                    'origin_branch_id' => fake()->randomElement($branchIds),
                    'destination_branch_id' => fake()->randomElement($branchIds),
                    'origin_hub_id' => fake()->randomElement($hubIds),
                    'destination_hub_id' => fake()->randomElement($hubIds),
                    'parcel_type_id' => fake()->randomElement($parcelTypeIds),
                    'weight' => fake()->randomFloat(2, 0.5, 50),
                    'charges' => fake()->randomFloat(2, 50, 1000),
                    'status_id' => fake()->randomElement($statusIds),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            DB::table('shipments')->insert($data);
        }

        // 10000 Tracking Records
        $shipmentIds = DB::table('shipments')->where('awb_number', 'like', 'AWBPERF%')->pluck('id')->toArray();
        $trackingCount = 10000;
        
        for ($i = 0; $i < ($trackingCount / $chunkSize); $i++) {
            $trackingData = [];
            for ($j = 0; $j < $chunkSize; $j++) {
                $trackingData[] = [
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'shipment_id' => fake()->randomElement($shipmentIds),
                    'status_id' => fake()->randomElement($statusIds),
                    'location' => fake()->city(),
                    'remarks' => fake()->sentence(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            DB::table('tracking_histories')->insert($trackingData);
        }
    }
}
