<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Shipment;
use App\Models\Manifest;
use App\Models\Bag;
use App\Models\Branch;
use App\Models\Customer;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Laravel\Sanctum\Sanctum;

class Phase931AuthorizationHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesAndPermissionsSeeder']);
        $this->artisan('db:seed', ['--class' => 'LkpStatusesSeeder']);
        $this->artisan('db:seed', ['--class' => 'NdrModuleSeeder']);
    }

    public function test_unauthorized_rto_returns_403()
    {
        $user = User::factory()->create();
        $user->assignRole('Delivery Staff'); // Not allowed to RTO
        
        $shipment = Shipment::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/v1/shipments/{$shipment->id}/rto");

        $response->assertStatus(403);
    }

    public function test_unauthorized_ndr_returns_403()
    {
        $user = User::factory()->create();
        $user->assignRole('Delivery Staff'); // Not allowed to NDR
        
        $shipment = Shipment::factory()->create();

        Sanctum::actingAs($user);

        $reason = \App\Models\LkpNdrReason::first();
        $response = $this->postJson("/api/v1/shipments/{$shipment->id}/ndr", [
            'reason_id' => $reason->id
        ]);

        $response->assertStatus(403);
    }

    public function test_unauthorized_seal_manifest_returns_403()
    {
        $user = User::factory()->create();
        // No roles/permissions

        $manifest = Manifest::factory()->create(['status_id' => \App\Models\LkpStatus::where('code', 'DRAFT')->first()->id]);

        $this->actingAs($user);
        
        // This simulates a filament action, which uses livewire, but we can test policy directly
        $this->assertFalse($user->can('seal', $manifest));
    }

    public function test_unauthorized_dispatch_bag_returns_403()
    {
        $user = User::factory()->create();
        // No roles/permissions

        $bag = Bag::factory()->create(['status_id' => \App\Models\LkpStatus::where('code', 'SEALED')->where('type', 'BAG_STATUS')->first()->id]);

        $this->actingAs($user);
        
        $this->assertFalse($user->can('dispatch', $bag));
    }

    public function test_branch_manager_cannot_access_other_branch()
    {
        $branch1 = Branch::factory()->create();
        $branch2 = Branch::factory()->create();

        $manager = User::factory()->create(['branch_id' => $branch1->id]);
        $manager->assignRole('Branch Manager');

        $shipmentInOtherBranch = Shipment::factory()->create([
            'origin_branch_id' => $branch2->id,
            'destination_branch_id' => $branch2->id,
        ]);

        $this->actingAs($manager);
        
        // Scope test: The shipment shouldn't even be retrievable
        $this->assertNull(Shipment::find($shipmentInOtherBranch->id));
        
        // Policy test: if somehow retrieved, policy should deny
        $this->assertFalse($manager->can('view', $shipmentInOtherBranch));
    }

    public function test_customer_cannot_access_other_shipment()
    {
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();

        $shipment = Shipment::factory()->create(['sender_id' => $customer2->id]);

        $this->actingAs($customer1, 'customer');

        // Customer uses api guard usually, but auth check
        $this->assertFalse($customer1->can('view', $shipment));
    }

    public function test_driver_cannot_access_other_assignment()
    {
        $driver1 = User::factory()->create();
        $driver1->assignRole('Delivery Staff');

        $driver2 = User::factory()->create();
        $driver2->assignRole('Delivery Staff');

        $shipment = Shipment::factory()->create(['status_id' => \App\Models\LkpStatus::where('code', 'OUT_FOR_DELIVERY')->first()->id]);
        $shipment->driverAssignments()->create([
            'driver_id' => $driver2->id,
            'assigned_at' => now(),
            'task_type' => 'DELIVERY',
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($driver1);

        $this->assertFalse($driver1->can('deliver', $shipment));
        
        // However, driver2 should be able to deliver
        $this->assertTrue($driver2->can('deliver', $shipment));
    }
}
