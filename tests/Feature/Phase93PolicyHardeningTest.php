<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Branch;
use App\Models\Hub;
use App\Models\Customer;
use App\Models\Shipment;
use App\Models\Manifest;
use App\Models\Invoice;
use App\Models\Driver;
use App\Models\DeliveryRunSheet;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class Phase93PolicyHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\LkpStatusesSeeder::class);

        // Ensure roles/permissions exist for testing
        Permission::firstOrCreate(['name' => 'view shipments']);
        Permission::firstOrCreate(['name' => 'edit shipments']);
        Permission::firstOrCreate(['name' => 'delete shipments']);
        Permission::firstOrCreate(['name' => 'view manifests']);
        Permission::firstOrCreate(['name' => 'delete manifests']);
        Permission::firstOrCreate(['name' => 'delete invoices']);
        Permission::firstOrCreate(['name' => 'cross_branch_access']);

        Role::firstOrCreate(['name' => 'Super Admin']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Branch Manager']);
        Role::firstOrCreate(['name' => 'Hub Manager']);
        Role::firstOrCreate(['name' => 'Delivery Staff']);
        $opManager = Role::firstOrCreate(['name' => 'Operations Manager']);
        $opManager->givePermissionTo(['view shipments', 'edit shipments']);
    }

    public function test_branch_manager_cannot_access_another_branch_shipment()
    {
        $branchA = Branch::factory()->create();
        $branchB = Branch::factory()->create();

        $managerA = User::factory()->create(['branch_id' => $branchA->id]);
        $managerA->assignRole('Branch Manager');
        $managerA->givePermissionTo(['view shipments', 'edit shipments']);

        $shipmentB = Shipment::factory()->create([
            'origin_branch_id' => $branchB->id,
            'destination_branch_id' => $branchB->id,
            'status_id' => \App\Models\LkpStatus::where('code', 'BOOKED')->first()->id
        ]);

        $this->actingAs($managerA);
        
        $this->assertFalse($managerA->can('view', $shipmentB));
        $this->assertFalse($managerA->can('update', $shipmentB));
    }

    public function test_hub_manager_cannot_access_another_hub_shipment()
    {
        $hubA = Hub::factory()->create();
        $hubB = Hub::factory()->create();

        $managerA = User::factory()->create(['hub_id' => $hubA->id]);
        $managerA->assignRole('Hub Manager');
        $managerA->givePermissionTo(['view shipments', 'edit shipments']);

        $shipmentB = Shipment::factory()->create([
            'origin_hub_id' => $hubB->id,
            'destination_hub_id' => $hubB->id,
            'status_id' => \App\Models\LkpStatus::where('code', 'BOOKED')->first()->id
        ]);

        $this->actingAs($managerA);
        
        $this->assertFalse($managerA->can('view', $shipmentB));
        $this->assertFalse($managerA->can('update', $shipmentB));
    }

    public function test_customer_cannot_access_another_customer_shipment()
    {
        $customerA = Customer::factory()->create();
        $customerB = Customer::factory()->create();

        $shipmentB = Shipment::factory()->create(['sender_id' => $customerB->id]);

        // Using OwnershipService internally ensures this fails
        $this->assertFalse($customerA->can('view', $shipmentB));
    }

    public function test_delivered_shipment_cannot_be_updated()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $shipment = Shipment::factory()->create([
            'status_id' => \App\Models\LkpStatus::where('code', 'DELIVERED')->first()->id
        ]);

        $this->actingAs($admin);
        
        // Super Admin might bypass Gate, but if tested via policy directly:
        $policy = new \App\Policies\ShipmentPolicy(new \App\Services\OwnershipService());
        $this->assertFalse($policy->update($admin, $shipment));
    }

    public function test_shipment_delete_is_prohibited()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $shipment = Shipment::factory()->create();

        $policy = new \App\Policies\ShipmentPolicy(new \App\Services\OwnershipService());
        $this->assertFalse($policy->delete($admin, $shipment));
        $this->assertFalse($policy->forceDelete($admin, $shipment));
    }

    public function test_manifest_delete_is_prohibited()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $manifest = Manifest::factory()->create(['status_id' => \App\Models\LkpStatus::where('code', 'DRAFT')->first()->id]);

        $policy = new \App\Policies\ManifestPolicy();
        $this->assertFalse($policy->delete($admin, $manifest));
    }

    public function test_invoice_delete_is_prohibited()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $invoice = Invoice::factory()->create();

        $policy = new \App\Policies\InvoicePolicy();
        $this->assertFalse($policy->delete($admin, $invoice));
    }
}
