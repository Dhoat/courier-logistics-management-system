<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\Bag;
use App\Models\User;
use App\Models\Hub;
use App\Models\Branch;
use App\Models\AuditLog;
use App\Models\TrackingHistory;
use App\Models\ShipmentScan;
use App\Services\ScanService;
use App\Jobs\ProcessBulkScans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StatusSeeder;
use Database\Seeders\NumberSequenceSeeder;

class Phase5ScanEngineTest extends TestCase
{
    use RefreshDatabase;

    protected ScanService $scanService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StatusSeeder::class);
        $this->seed(NumberSequenceSeeder::class);

        $this->scanService = app(ScanService::class);
    }

    public function test_valid_out_scan_updates_status_and_tracking()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        
        $hub = Hub::factory()->create();
        
        $statusBagged = \App\Models\LkpStatus::where('code', 'BAGGED')->where('type', 'SHIPMENT_STATUS')->first();
        $shipment = Shipment::factory()->create(['status_id' => $statusBagged->id]);

        $statusDispatched = \App\Models\LkpStatus::where('code', 'DISPATCHED')->where('type', 'BAG_STATUS')->first();
        $bag = Bag::factory()->create([
            'status_id' => $statusDispatched->id,
            'source_type' => Hub::class,
            'source_id' => $hub->id,
            'destination_type' => Hub::class,
            'destination_id' => $hub->id,
        ]);
        
        $shipment->bagShipments()->create(['bag_id' => $bag->id]);

        $result = $this->scanService->performOutScan($shipment->id, $bag->id, $admin);

        $this->assertEquals('success', $result['status']);
        $this->assertEquals('IN_TRANSIT', $shipment->fresh()->status->code);
        $this->assertDatabaseHas('shipment_scans', [
            'shipment_id' => $shipment->id,
            'bag_id' => $bag->id,
            'scan_type' => 'OUT_SCAN',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'OUT_SCAN']);
        $this->assertDatabaseHas('tracking_histories', ['remarks' => 'Shipment departed from System']);
    }

    public function test_valid_in_scan_updates_status_and_tracking()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        
        $hub = Hub::factory()->create();
        
        $statusInTransit = \App\Models\LkpStatus::where('code', 'IN_TRANSIT')->where('type', 'SHIPMENT_STATUS')->first();
        $shipment = Shipment::factory()->create(['status_id' => $statusInTransit->id]);

        $statusDispatched = \App\Models\LkpStatus::where('code', 'DISPATCHED')->where('type', 'BAG_STATUS')->first();
        $bag = Bag::factory()->create([
            'status_id' => $statusDispatched->id,
            'source_type' => Hub::class,
            'source_id' => $hub->id,
            'destination_type' => Hub::class,
            'destination_id' => $hub->id,
        ]);

        // Create the pre-requisite OUT_SCAN
        ShipmentScan::create([
            'shipment_id' => $shipment->id,
            'bag_id' => $bag->id,
            'scan_type' => 'OUT_SCAN',
            'scanned_by' => $admin->id,
            'location_type' => Hub::class,
            'location_id' => $hub->id,
            'scanned_at' => now()->subMinutes(10),
        ]);

        $result = $this->scanService->performInScan($shipment->id, $admin);

        $this->assertEquals('success', $result['status']);
        $this->assertEquals('ARRIVED_AT_DESTINATION', $shipment->fresh()->status->code);
        $this->assertDatabaseHas('shipment_scans', [
            'shipment_id' => $shipment->id,
            'scan_type' => 'IN_SCAN',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'IN_SCAN']);
        $this->assertDatabaseHas('tracking_histories', ['remarks' => 'Shipment arrived at System']);
    }

    public function test_duplicate_scan_protection_throws_exception()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        
        $hub = Hub::factory()->create();
        
        $statusBagged = \App\Models\LkpStatus::where('code', 'BAGGED')->where('type', 'SHIPMENT_STATUS')->first();
        $shipment = Shipment::factory()->create(['status_id' => $statusBagged->id]);

        $statusDispatched = \App\Models\LkpStatus::where('code', 'DISPATCHED')->where('type', 'BAG_STATUS')->first();
        $bag = Bag::factory()->create([
            'status_id' => $statusDispatched->id,
            'source_type' => Hub::class,
            'source_id' => $hub->id,
        ]);
        
        $shipment->bagShipments()->create(['bag_id' => $bag->id]);

        $meta = ['request_id' => 'unique-123'];

        // First OUT_SCAN
        $this->scanService->performOutScan($shipment->id, $bag->id, $admin, $meta);
        
        // Count audits to make sure they don't double
        $auditCount = AuditLog::where('action', 'OUT_SCAN')->count();
        
        // Second OUT_SCAN with same request_id
        $result = $this->scanService->performOutScan($shipment->id, $bag->id, $admin, $meta);
        
        $this->assertEquals('Duplicate request ignored.', $result['message']);
        
        // Assert no new audit
        $this->assertEquals($auditCount, AuditLog::where('action', 'OUT_SCAN')->count());
    }

    public function test_location_authorization_blocks_invalid_scans()
    {
        $branchManager = User::factory()->create([
            'branch_id' => Branch::factory()->create()->id,
        ]);
        $branchManager->assignRole('Branch Manager');
        
        $hub = Hub::factory()->create(); // different location
        
        $statusBagged = \App\Models\LkpStatus::where('code', 'BAGGED')->where('type', 'SHIPMENT_STATUS')->first();
        $shipment = Shipment::factory()->create(['status_id' => $statusBagged->id]);

        $statusDispatched = \App\Models\LkpStatus::where('code', 'DISPATCHED')->where('type', 'BAG_STATUS')->first();
        $bag = Bag::factory()->create([
            'status_id' => $statusDispatched->id,
            'source_type' => Hub::class,
            'source_id' => $hub->id, // Source is Hub, but User is Branch
        ]);
        
        $shipment->bagShipments()->create(['bag_id' => $bag->id]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("User location does not match Bag source.");

        $this->scanService->performOutScan($shipment->id, $bag->id, $branchManager);
    }

    public function test_bulk_scan_job_processes_batches()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        
        $hub = Hub::factory()->create();
        
        $statusBagged = \App\Models\LkpStatus::where('code', 'BAGGED')->where('type', 'SHIPMENT_STATUS')->first();
        $shipments = Shipment::factory()->count(5)->create(['status_id' => $statusBagged->id]);

        $statusDispatched = \App\Models\LkpStatus::where('code', 'DISPATCHED')->where('type', 'BAG_STATUS')->first();
        $bag = Bag::factory()->create([
            'status_id' => $statusDispatched->id,
            'source_type' => Hub::class,
            'source_id' => $hub->id,
            'destination_type' => Hub::class,
            'destination_id' => $hub->id,
        ]);
        
        foreach ($shipments as $shipment) {
            $shipment->bagShipments()->create(['bag_id' => $bag->id]);
        }

        $job = new ProcessBulkScans($shipments->pluck('id')->toArray(), 'OUT_SCAN', $bag->id, $admin);
        $job->handle($this->scanService);

        foreach ($shipments as $shipment) {
            $this->assertEquals('IN_TRANSIT', $shipment->fresh()->status->code);
        }
        
        $this->assertEquals(5, ShipmentScan::where('scan_type', 'OUT_SCAN')->count());
    }

    public function test_soft_deleted_shipments_cannot_be_scanned()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        
        $hub = Hub::factory()->create();
        
        $statusBagged = \App\Models\LkpStatus::where('code', 'BAGGED')->where('type', 'SHIPMENT_STATUS')->first();
        $shipment = Shipment::factory()->create(['status_id' => $statusBagged->id]);
        $shipment->delete(); // Soft delete

        $statusDispatched = \App\Models\LkpStatus::where('code', 'DISPATCHED')->where('type', 'BAG_STATUS')->first();
        $bag = Bag::factory()->create([
            'status_id' => $statusDispatched->id,
            'source_type' => Hub::class,
            'source_id' => $hub->id,
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Cannot process soft-deleted shipment.");

        $this->scanService->performOutScan($shipment->id, $bag->id, $admin);
    }
}
