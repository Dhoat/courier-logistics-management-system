<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Shipment;
use App\Models\Customer;
use App\Models\Branch;
use App\Models\Hub;
use App\Models\LkpParcelType;
use App\Models\LkpStatus;

class ShipmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'NumberSequenceSeeder']);
        $this->artisan('db:seed', ['--class' => 'RolesAndPermissionsSeeder']);
        $this->artisan('db:seed', ['--class' => 'StatusSeeder']);
        $this->artisan('db:seed', ['--class' => 'ParcelTypeSeeder']);
    }

    public function test_admin_can_create_shipment()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $customer = Customer::factory()->create();
        $hub = Hub::factory()->create();
        $branch = Branch::factory()->create(['city_id' => $hub->city_id]);
        $parcelType = LkpParcelType::first();
        $status = LkpStatus::first();

        $payload = [
            'shipment_date' => now()->toDateString(),
            'sender_id' => $customer->id,
            'receiver_name' => 'John Doe',
            'receiver_phone' => '1234567890',
            'receiver_address' => '123 Test St',
            'origin_branch_id' => $branch->id,
            'destination_branch_id' => $branch->id,
            'origin_hub_id' => $hub->id,
            'destination_hub_id' => $hub->id,
            'parcel_type_id' => $parcelType->id,
            'weight' => 10.5,
            'charges' => 500,
            'status_id' => $status->id,
        ];

        // Assuming a livewire/filament creation flow, but simulating the backend service call
        $service = app(\App\Services\ShipmentService::class);
        $shipment = $service->createShipment($payload, $admin->id);

        $this->assertDatabaseHas('shipments', [
            'receiver_name' => 'John Doe',
            'weight' => 10.5,
        ]);
        
        $this->assertNotNull($shipment->awb_number);
    }
}
