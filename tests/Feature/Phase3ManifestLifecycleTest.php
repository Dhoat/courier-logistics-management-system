<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\Manifest;
use App\Models\User;
use App\Models\Branch;
use App\Models\AuditLog;
use App\Models\TrackingHistory;
use App\Services\ManifestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StatusSeeder;
use Database\Seeders\NumberSequenceSeeder;

class Phase3ManifestLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected ManifestService $manifestService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StatusSeeder::class);
        $this->seed(NumberSequenceSeeder::class);

        $this->manifestService = app(ManifestService::class);
    }

    public function test_manifest_number_generation()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $branch = Branch::factory()->create();

        $manifest = $this->manifestService->createManifest([
            'source_type' => Branch::class,
            'source_id' => $branch->id,
            'destination_type' => Branch::class,
            'destination_id' => $branch->id,
            'transport_mode' => 'ROAD',
            'created_by' => $admin->id,
        ]);

        $this->assertNotNull($manifest->manifest_number);
        $this->assertStringStartsWith('MNF', $manifest->manifest_number);
        $this->assertEquals('DRAFT', $manifest->status->code);
    }

    public function test_cannot_add_non_booked_shipment()
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $branch = Branch::factory()->create();
        $manifest = $this->manifestService->createManifest([
            'source_type' => Branch::class,
            'source_id' => $branch->id,
            'destination_type' => Branch::class,
            'destination_id' => $branch->id,
            'transport_mode' => 'ROAD',
        ]);

        $statusInTransit = \App\Models\LkpStatus::where('code', 'IN_TRANSIT')->first();
        $shipment = Shipment::factory()->create(['status_id' => $statusInTransit->id]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Only BOOKED shipments can be added.");

        $this->manifestService->addShipmentsToManifest($manifest->id, [$shipment->id]);
    }

    public function test_cannot_add_shipment_to_multiple_active_manifests()
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $branch = Branch::factory()->create();
        $manifest1 = $this->manifestService->createManifest([
            'source_type' => Branch::class,
            'source_id' => $branch->id,
            'destination_type' => Branch::class,
            'destination_id' => $branch->id,
            'transport_mode' => 'ROAD',
        ]);

        $manifest2 = $this->manifestService->createManifest([
            'source_type' => Branch::class,
            'source_id' => $branch->id,
            'destination_type' => Branch::class,
            'destination_id' => $branch->id,
            'transport_mode' => 'ROAD',
        ]);

        $statusBooked = \App\Models\LkpStatus::where('code', 'BOOKED')->first();
        $shipment = Shipment::factory()->create(['status_id' => $statusBooked->id]);

        // Add to first manifest
        $this->manifestService->addShipmentsToManifest($manifest1->id, [$shipment->id]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Only BOOKED shipments can be added.");

        // Try adding to second manifest
        $this->manifestService->addShipmentsToManifest($manifest2->id, [$shipment->id]);
    }

    public function test_state_machine_transitions_and_audits()
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $branch = Branch::factory()->create();
        $manifest = $this->manifestService->createManifest([
            'source_type' => Branch::class,
            'source_id' => $branch->id,
            'destination_type' => Branch::class,
            'destination_id' => $branch->id,
            'transport_mode' => 'ROAD',
        ]);

        $statusBooked = \App\Models\LkpStatus::where('code', 'BOOKED')->first();
        $shipment = Shipment::factory()->create(['status_id' => $statusBooked->id]);

        // ADD SHIPMENT
        AuditLog::query()->delete();
        TrackingHistory::query()->delete();
        $this->manifestService->addShipmentsToManifest($manifest->id, [$shipment->id]);
        
        $this->assertDatabaseHas('audit_logs', ['action' => 'ADD_SHIPMENT']);
        $this->assertDatabaseHas('tracking_histories', ['remarks' => "Added to Manifest {$manifest->manifest_number}"]);
        
        // SEAL
        AuditLog::query()->delete();
        $this->manifestService->sealManifest($manifest->id, $admin->id);
        $manifest->refresh();
        $this->assertEquals('SEALED', $manifest->status->code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'SEAL']);

        // DISPATCH
        AuditLog::query()->delete();
        $this->manifestService->dispatchManifest($manifest->id, $admin->id);
        $manifest->refresh();
        $this->assertEquals('DISPATCHED', $manifest->status->code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'DISPATCH']);

        // RECEIVE
        AuditLog::query()->delete();
        $this->manifestService->receiveManifest($manifest->id, $admin->id);
        $manifest->refresh();
        $this->assertEquals('RECEIVED', $manifest->status->code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'RECEIVE']);
    }

    public function test_cannot_receive_empty_manifest()
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $branch = Branch::factory()->create();
        $manifest = $this->manifestService->createManifest([
            'source_type' => Branch::class,
            'source_id' => $branch->id,
            'destination_type' => Branch::class,
            'destination_id' => $branch->id,
            'transport_mode' => 'ROAD',
        ]);

        // Manually push it to dispatched state to bypass seal checks
        $dispatchedStatusId = \App\Models\LkpStatus::where('code', 'DISPATCHED')->first()->id;
        $manifest->update(['status_id' => $dispatchedStatusId]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Cannot receive an empty manifest.");

        $this->manifestService->receiveManifest($manifest->id, $admin->id);
    }

    public function test_cancellation_tracking_logs()
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $branch = Branch::factory()->create();
        $manifest = $this->manifestService->createManifest([
            'source_type' => Branch::class,
            'source_id' => $branch->id,
            'destination_type' => Branch::class,
            'destination_id' => $branch->id,
            'transport_mode' => 'ROAD',
        ]);

        $statusBooked = \App\Models\LkpStatus::where('code', 'BOOKED')->first();
        $shipment = Shipment::factory()->create(['status_id' => $statusBooked->id]);

        $this->manifestService->addShipmentsToManifest($manifest->id, [$shipment->id]);

        TrackingHistory::query()->delete();
        AuditLog::query()->delete();

        // CANCEL
        $this->manifestService->cancelManifest($manifest->id, $admin->id);
        
        // Ensure "Manifest Cancelled" tracking exists
        $this->assertDatabaseHas('tracking_histories', [
            'shipment_id' => $shipment->id,
            'remarks' => "Manifest {$manifest->manifest_number} Cancelled"
        ]);
        
        // Ensure NO "Removed from Manifest" tracking duplicate
        $this->assertDatabaseMissing('tracking_histories', [
            'shipment_id' => $shipment->id,
            'remarks' => "Removed from Manifest {$manifest->manifest_number}"
        ]);

        $this->assertDatabaseHas('audit_logs', ['action' => 'CANCEL']);
        
        $shipment->refresh();
        $this->assertEquals('BOOKED', $shipment->status->code);
    }
}
