<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SystemLookupSeeder;

class Phase2ASoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Database\Seeders\StatusSeeder::class);
    }

    public function test_shipment_soft_delete()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $statusBooked = \App\Models\LkpStatus::where('code', 'BOOKED')->first();
        
        $shipment = Shipment::factory()->create([
            'status_id' => $statusBooked->id
        ]);

        $this->actingAs($admin);

        // Can delete is false because they are immutable via policy
        $this->assertFalse($admin->can('delete', $shipment));
        
        $shipment->delete();

        $this->assertSoftDeleted('shipments', [
            'id' => $shipment->id,
        ]);
    }

    public function test_shipment_cannot_be_deleted_if_not_booked()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $statusInTransit = \App\Models\LkpStatus::where('code', 'IN_TRANSIT')->first();
        
        $shipment = Shipment::factory()->create([
            'status_id' => $statusInTransit->id
        ]);

        $this->actingAs($admin);

        $this->assertFalse($admin->can('delete', $shipment));
    }

    public function test_shipment_restore()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $statusBooked = \App\Models\LkpStatus::where('code', 'BOOKED')->first();
        
        $shipment = Shipment::factory()->create([
            'status_id' => $statusBooked->id
        ]);

        $shipment->delete();

        $this->actingAs($admin);
        
        $this->assertTrue($admin->can('restore', $shipment));
        
        $shipment->restore();

        $this->assertNotSoftDeleted('shipments', [
            'id' => $shipment->id,
        ]);
    }

    public function test_force_delete_super_admin_only()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('Super Admin');

        $shipment = Shipment::factory()->create();
        $shipment->delete();

        // Admin cannot force delete
        $this->actingAs($admin);
        $this->assertFalse($admin->can('forceDelete', $shipment));

        // Super Admin cannot force delete via policy
        $this->actingAs($superAdmin);
        $this->assertFalse($superAdmin->can('forceDelete', $shipment));
        
        $shipment->forceDelete();

        $this->assertDatabaseMissing('shipments', [
            'id' => $shipment->id,
        ]);
    }

    public function test_audit_log_created_on_delete()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $statusBooked = \App\Models\LkpStatus::where('code', 'BOOKED')->first();
        
        $shipment = Shipment::factory()->create([
            'status_id' => $statusBooked->id
        ]);

        // Clear creation logs
        AuditLog::query()->delete();

        $shipment->delete();

        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => Shipment::class,
            'entity_id' => $shipment->awb_number ?? $shipment->id,
            'action' => 'SOFT_DELETE'
        ]);
    }
}
