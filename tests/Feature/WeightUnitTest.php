<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class WeightUnitTest extends TestCase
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

    protected function getBasePayload(): array
    {
        $customer = \App\Models\Customer::factory()->create();
        $hub = \App\Models\Hub::factory()->create();
        $branch = \App\Models\Branch::factory()->create(['city_id' => $hub->city_id]);
        $parcelType = \App\Models\LkpParcelType::first();

        return [
            'shipment_date' => now()->toDateString(),
            'sender_id' => $customer->id,
            'receiver_name' => 'John Doe',
            'receiver_phone' => '1234567890',
            'receiver_address' => '123 Test St',
            'origin_branch_id' => $branch->id,
            'destination_branch_id' => $branch->id,
            'parcel_type_id' => $parcelType->id,
            'charges' => 500,
        ];
    }

    public function test_kg_weight_saved_correctly()
    {
        $admin = \App\Models\User::factory()->create();
        $admin->assignRole('Super Admin');
        $status = \App\Models\LkpStatus::first();

        $payload = array_merge($this->getBasePayload(), [
            'weight' => 1.5,
            'weight_unit' => 'KG',
        ]);

        $service = app(\App\Services\ShipmentService::class);
        $shipment = $service->createShipment($payload, $admin->id);

        $this->assertEquals(1.5, $shipment->weight);
        $this->assertEquals(\App\Enums\WeightUnit::KG, $shipment->weight_unit);
    }

    public function test_gram_weight_converted_to_kg()
    {
        $admin = \App\Models\User::factory()->create();
        $admin->assignRole('Super Admin');
        $status = \App\Models\LkpStatus::first();

        $payload = array_merge($this->getBasePayload(), [
            'weight' => 500, // 500 grams
            'weight_unit' => 'GRAM',
        ]);

        $service = app(\App\Services\ShipmentService::class);
        $shipment = $service->createShipment($payload, $admin->id);

        $this->assertEquals(0.50, $shipment->weight);
        $this->assertEquals(\App\Enums\WeightUnit::GRAM, $shipment->weight_unit);
    }

    public function test_default_weight_unit_is_kg()
    {
        $admin = \App\Models\User::factory()->create();
        $admin->assignRole('Super Admin');
        $status = \App\Models\LkpStatus::first();

        $payload = array_merge($this->getBasePayload(), [
            'weight' => 2.0,
            // no weight_unit provided
        ]);

        $service = app(\App\Services\ShipmentService::class);
        $shipment = $service->createShipment($payload, $admin->id);

        $this->assertEquals(2.0, $shipment->weight);
        $this->assertEquals(\App\Enums\WeightUnit::KG, $shipment->weight_unit);
    }

    public function test_api_backward_compatibility()
    {
        // This simulates the behavior required for backward compatibility where existing APIs
        // just pass weight, and it should resolve as KG.
        $this->test_default_weight_unit_is_kg();
    }

    public function test_invalid_weight_rejected()
    {
        $admin = \App\Models\User::factory()->create();
        $admin->assignRole('Super Admin');
        $status = \App\Models\LkpStatus::first();

        $payload = array_merge($this->getBasePayload(), [
            'weight' => 0,
            'weight_unit' => 'KG',
        ]);

        $service = app(\App\Services\ShipmentService::class);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Weight must be greater than 0.');

        $service->createShipment($payload, $admin->id);
    }

    public function test_decimal_precision_preserved()
    {
        $admin = \App\Models\User::factory()->create();
        $admin->assignRole('Super Admin');
        $status = \App\Models\LkpStatus::first();

        $payload = array_merge($this->getBasePayload(), [
            'weight' => 1, // 1 gram
            'weight_unit' => 'GRAM',
        ]);

        $service = app(\App\Services\ShipmentService::class);
        $shipment = $service->createShipment($payload, $admin->id);

        $this->assertEquals(0.001, $shipment->weight);
        $this->assertEquals(\App\Enums\WeightUnit::GRAM, $shipment->weight_unit);
    }
}
