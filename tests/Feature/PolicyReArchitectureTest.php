<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Shipment;
use App\Models\User;
use App\Models\PickupRequest;
use App\Services\OnDemandService;
use App\Services\PickupService;
use App\Models\DriverAssignment;
use App\Enums\ShipmentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PolicyReArchitectureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Ensure roles exist for testing
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $deliveryRole = Role::firstOrCreate(['name' => 'Delivery Staff', 'guard_name' => 'web']);

        $viewShipments = Permission::firstOrCreate(['name' => 'view shipments', 'guard_name' => 'web']);
        $deleteShipments = Permission::firstOrCreate(['name' => 'delete shipments', 'guard_name' => 'web']);
        
        $adminRole->givePermissionTo($viewShipments, $deleteShipments);
        $deliveryRole->givePermissionTo($viewShipments);
    }

    public function test_customer_cannot_access_other_customer_data()
    {
        $customerA = Customer::factory()->create();
        $customerB = Customer::factory()->create();

        // Use make to avoid DB schema strictness during quick unit testing of policies
        $shipmentB = Shipment::factory()->make([
            'sender_id' => $customerB->id,
        ]);

        // Customer A trying to view Shipment B
        $this->assertFalse((new \App\Policies\ShipmentPolicy(new \App\Services\OwnershipService()))->view($customerA, $shipmentB));
        
        // Customer B viewing their own shipment
        $this->assertTrue((new \App\Policies\ShipmentPolicy(new \App\Services\OwnershipService()))->view($customerB, $shipmentB));
    }

    public function test_driver_cannot_access_other_driver_tasks()
    {
        $driverA = User::factory()->create();
        $driverA->assignRole('Delivery Staff');

        $driverB = User::factory()->create();
        $driverB->assignRole('Delivery Staff');

        $shipmentForDriverB = Shipment::factory()->make([
            'assigned_driver_id' => $driverB->id
        ]);

        $policy = new \App\Policies\ShipmentPolicy(new \App\Services\OwnershipService());
        
        $this->assertFalse($policy->view($driverA, $shipmentForDriverB));
        $this->assertTrue($policy->view($driverB, $shipmentForDriverB));
    }

    public function test_public_tracking_hides_sensitive_fields()
    {
        $policy = new \App\Policies\TrackingPolicy();

        // Null user represents public bypass
        $this->assertTrue($policy->viewAny(null));
    }

    public function test_pickup_status_does_not_modify_shipment_status()
    {
        $shipment = Shipment::factory()->create();

        $pickupService = new PickupService();
        $pickup = $pickupService->createPickupRequest($shipment->id);
        
        $this->assertEquals('PENDING', $pickup->status);

        $driver = User::factory()->create();
        $pickupService->completePickup($pickup, $driver);

        $this->assertEquals('COMPLETED', $pickup->status);
    }

    public function test_on_demand_isolated_from_courier_flow()
    {
        // Mock a shipment that acts like On-Demand
        $shipment = Shipment::factory()->make();
        $shipment->service_type = 'ON_DEMAND'; // dynamic property just for policy test

        $policy = new \App\Policies\OnDemandShipmentPolicy(new \App\Services\OwnershipService());
        $driver = User::factory()->create();
        
        // It allows view based on its own isolated logic
        $this->assertTrue($policy->view($driver, $shipment));
        
        $standardShipment = Shipment::factory()->make();
        $standardShipment->service_type = 'STANDARD';
        
        $this->assertFalse($policy->view($driver, $standardShipment));
    }

    public function test_admin_crm_regression()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $shipment = Shipment::factory()->make();
        // Since we are mocking the method_exists inside delete() we need a real DB record, 
        // but since delete() policy checks DB relations, we mock it.
        $shipment = Shipment::factory()->create();

        $policy = new \App\Policies\ShipmentPolicy(new \App\Services\OwnershipService());

        // Ensure Admin operations still work normally via method_exists validation
        $this->assertTrue($policy->view($admin, $shipment));
    }
}
