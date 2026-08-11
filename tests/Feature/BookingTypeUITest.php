<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class BookingTypeUITest extends TestCase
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

    public function test_booking_type_dropdown_defaults_to_walkin()
    {
        $admin = \App\Models\User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->actingAs($admin);

        \Livewire\Livewire::test(\App\Filament\Resources\ShipmentResource\Pages\CreateShipment::class)
            ->assertFormSet([
                'sender_type' => \App\Enums\SenderType::WALK_IN->value,
            ]);
    }

    public function test_registered_customer_ui_visibility()
    {
        $admin = \App\Models\User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->actingAs($admin);

        \Livewire\Livewire::test(\App\Filament\Resources\ShipmentResource\Pages\CreateShipment::class)
            ->fillForm([
                'sender_type' => \App\Enums\SenderType::REGISTERED->value,
            ])
            ->assertFormFieldIsVisible('sender_id')
            ->assertFormFieldIsHidden('sender_name_snapshot');
    }

    public function test_walkin_customer_ui_visibility()
    {
        $admin = \App\Models\User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->actingAs($admin);

        \Livewire\Livewire::test(\App\Filament\Resources\ShipmentResource\Pages\CreateShipment::class)
            ->fillForm([
                'sender_type' => \App\Enums\SenderType::WALK_IN->value,
            ])
            ->assertFormFieldIsVisible('sender_name_snapshot')
            ->assertFormFieldIsHidden('sender_id');
    }

    public function test_backward_compatible_api_payload()
    {
        $admin = \App\Models\User::factory()->create();
        $admin->assignRole('Super Admin');
        
        $customer = \App\Models\Customer::factory()->create();
        $hub = \App\Models\Hub::factory()->create();
        $branch = \App\Models\Branch::factory()->create(['city_id' => $hub->city_id]);
        $parcelType = \App\Models\LkpParcelType::first();
        $status = \App\Models\LkpStatus::first();

        // No sender_type explicitly provided
        $payload = [
            'shipment_date' => now()->toDateString(),
            'sender_id' => $customer->id,
            'receiver_name' => 'John Doe',
            'receiver_phone' => '1234567890',
            'receiver_address' => '123 Test St',
            'origin_branch_id' => $branch->id,
            'destination_branch_id' => $branch->id,
            'parcel_type_id' => $parcelType->id,
            'weight' => 10.5,
            'charges' => 500,
        ];

        $service = app(\App\Services\ShipmentService::class);
        $shipment = $service->createShipment($payload, $admin->id);

        $this->assertEquals(\App\Enums\SenderType::REGISTERED, $shipment->sender_type);
        $this->assertEquals($customer->id, $shipment->sender_id);
    }
}
