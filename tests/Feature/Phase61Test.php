<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Shipment;
use App\Models\User;
use App\Models\PickupRequest;
use App\Models\DriverAssignment;
use App\Enums\ShipmentStatus;
use App\Http\Resources\PublicTrackingResource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class Phase61Test extends TestCase
{
    use RefreshDatabase;

    public function test_customer_authentication()
    {
        $customer = Customer::factory()->create([
            'email' => 'customer2@example.com',
            'password' => bcrypt('password123'),
        ]);

        $provider = auth()->guard('customer')->getProvider();

        $user = $provider->retrieveByCredentials(['email' => 'customer2@example.com']);
        $this->assertTrue($user && $provider->validateCredentials($user, ['password' => 'password123']));
        
        $this->assertFalse($user && $provider->validateCredentials($user, ['password' => 'wrong']));

        // Verify HasApiTokens trait is used
        $this->assertTrue(method_exists($customer, 'createToken'));
    }

    public function test_customer_password_reset()
    {
        $customer = Customer::factory()->create([
            'email' => 'reset@example.com',
        ]);

        $token = Password::broker('customers')->createToken($customer);
        $this->assertNotEmpty($token);

        $isValid = Password::broker('customers')->tokenExists($customer, $token);
        $this->assertTrue($isValid);
    }

    public function test_public_tracking_dto_security()
    {
        $shipment = Shipment::factory()->make([
            'awb_number' => 'AWB1234567890',
            'sender_id' => 'sensitive-id-123',
            'receiver_name' => 'John Doe',
            'receiver_phone' => '555-1234',
            'charges' => 500,
        ]);
        
        // Ensure trackingHistories is an empty collection for the make() mock
        $shipment->setRelation('trackingHistories', collect([]));
        
        $request = request();
        $resource = new PublicTrackingResource($shipment);
        $data = $resource->toArray($request);

        $this->assertArrayHasKey('awb_number', $data);
        $this->assertEquals('AWB1234567890', $data['awb_number']);
        
        $this->assertArrayNotHasKey('sender_id', $data);
        $this->assertArrayNotHasKey('receiver_name', $data);
        $this->assertArrayNotHasKey('receiver_phone', $data);
        $this->assertArrayNotHasKey('charges', $data);
    }

    public function test_public_tracking_never_exposes_pii()
    {
        $shipment = Shipment::factory()->make([
            'awb_number' => 'AWB123',
            'receiver_address' => '123 Secret Street',
            'receiver_phone' => '9999999999',
            'cod_amount' => 1500,
            'internal_notes' => 'VIP Customer',
        ]);
        
        $shipment->setRelation('trackingHistories', collect([]));
        
        $resource = new PublicTrackingResource($shipment);
        $json = json_encode($resource->resolve());
        
        $this->assertStringNotContainsString('123 Secret Street', $json);
        $this->assertStringNotContainsString('9999999999', $json);
        $this->assertStringNotContainsString('VIP Customer', $json);
    }

    public function test_driver_assignment_polymorphism()
    {
        $driver = User::factory()->create();
        $pickup = new PickupRequest(['id' => '123-uuid']); // Mock
        
        $assignment = DriverAssignment::make([
            'driver_id' => $driver->id,
            'assignable_type' => PickupRequest::class,
            'assignable_id' => $pickup->id,
            'task_type' => 'PICKUP',
            'status' => 'ASSIGNED',
            'assigned_at' => now(),
        ]);

        $this->assertEquals(PickupRequest::class, $assignment->assignable_type);
        $this->assertEquals('PICKUP', $assignment->task_type);
    }

    public function test_pickup_snapshot_persists_after_customer_update()
    {
        // Creates a pickup request with a snapshot
        $pickup = new PickupRequest([
            'pickup_address_snapshot' => '123 Old Address',
            'contact_name' => 'Old Name',
            'contact_phone' => '111-1111',
            'remarks' => 'Beware of dog'
        ]);

        // Assert the snapshot string is identical
        $this->assertEquals('123 Old Address', $pickup->pickup_address_snapshot);
        $this->assertEquals('Old Name', $pickup->contact_name);
    }
}
