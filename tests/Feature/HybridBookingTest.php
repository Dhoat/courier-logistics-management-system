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
use App\Services\ShipmentService;

class HybridBookingTest extends TestCase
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

    public function test_registered_customer_can_create_shipment()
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
        ];

        $service = app(ShipmentService::class);
        $shipment = $service->createShipment($payload, $admin->id);

        $this->assertEquals(\App\Enums\SenderType::REGISTERED, $shipment->sender_type);
        $this->assertEquals($customer->id, $shipment->sender_id);
        $this->assertNotNull($shipment->parcel_type_id);
    }

    public function test_walkin_customer_can_create_shipment()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $hub = Hub::factory()->create();
        $branch = Branch::factory()->create(['city_id' => $hub->city_id]);
        $parcelType = LkpParcelType::first();
        $status = LkpStatus::first();

        $payload = [
            'shipment_date' => now()->toDateString(),
            'sender_name_snapshot' => 'Walkin User',
            'sender_phone_snapshot' => '9876543210',
            'receiver_name' => 'Jane Doe',
            'receiver_phone' => '1234567890',
            'receiver_address' => '123 Test St',
            'origin_branch_id' => $branch->id,
            'destination_branch_id' => $branch->id,
            'origin_hub_id' => $hub->id,
            'destination_hub_id' => $hub->id,
            'parcel_type_id' => $parcelType->id,
            'weight' => 5.0,
            'charges' => 200,
        ];

        $service = app(ShipmentService::class);
        $shipment = $service->createShipment($payload, $admin->id);

        $this->assertEquals(\App\Enums\SenderType::WALK_IN, $shipment->sender_type);
        $this->assertNull($shipment->sender_id);
        $this->assertEquals('Walkin User', $shipment->sender_name_snapshot);
    }

    public function test_sender_snapshot_persists()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $hub = Hub::factory()->create();
        $branch = Branch::factory()->create(['city_id' => $hub->city_id]);
        $parcelType = LkpParcelType::first();
        $status = LkpStatus::first();

        $payload = [
            'shipment_date' => now()->toDateString(),
            'sender_type' => 'WALK_IN',
            'sender_name_snapshot' => 'Snapshot User',
            'sender_phone_snapshot' => '5555555555',
            'sender_email_snapshot' => 'snap@example.com',
            'sender_address_snapshot' => 'Snapshot Address 123',
            'receiver_name' => 'Jane Doe',
            'receiver_phone' => '1234567890',
            'receiver_address' => '123 Test St',
            'origin_branch_id' => $branch->id,
            'destination_branch_id' => $branch->id,
            'origin_hub_id' => $hub->id,
            'destination_hub_id' => $hub->id,
            'parcel_type_id' => $parcelType->id,
            'weight' => 2.0,
            'charges' => 100,
        ];

        $service = app(ShipmentService::class);
        $shipment = $service->createShipment($payload, $admin->id);

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'sender_type' => 'WALK_IN',
            'sender_name_snapshot' => 'Snapshot User',
            'sender_email_snapshot' => 'snap@example.com',
            'sender_address_snapshot' => 'Snapshot Address 123',
        ]);
    }
}
