<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\DeliveryRunSheet;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Branch;
use App\Models\LkpStatus;
use App\Models\TrackingHistory;
use App\Services\DrsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DrsServiceTest extends TestCase
{
    use RefreshDatabase;

    protected DrsService $drsService;
    protected User $driver;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->drsService = app(DrsService::class);
        $this->artisan('db:seed', ['--class' => 'RolesAndPermissionsSeeder']);
        
        $this->driver = User::factory()->create();
        $this->driver->assignRole('Delivery Staff');
        
        $this->branch = Branch::factory()->create();
    }

    public function test_drs_number_format_is_correct()
    {
        $drsNumber = $this->drsService->generateDrsNumber();
        $date = now()->format('Ymd');
        
        $this->assertStringStartsWith("DRS-{$date}-", $drsNumber);
        $this->assertEquals(19, strlen($drsNumber));
    }

    public function test_assign_shipments_enforces_eligibility_rules()
    {
        $drs = $this->drsService->createDrs([
            'driver_id' => $this->driver->id,
            'branch_id' => $this->branch->id,
        ]);

        $invalidStatus = LkpStatus::firstOrCreate(['code' => 'DELIVERED'], ['name' => 'Delivered', 'type' => 'GENERAL']);
        $shipment = Shipment::factory()->create(['status_id' => $invalidStatus->id]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Must be Ready For Delivery or At Destination Branch");

        $this->drsService->assignShipments($drs, [$shipment->id]);
    }

    public function test_assign_shipments_rejects_already_assigned_active_drs()
    {
        $drs1 = $this->drsService->createDrs([
            'driver_id' => $this->driver->id,
            'branch_id' => $this->branch->id,
        ]);

        $status = LkpStatus::firstOrCreate(['code' => 'READY_FOR_DELIVERY'], ['name' => 'Ready For Delivery', 'type' => 'GENERAL']);
        $shipment = Shipment::factory()->create(['status_id' => $status->id]);

        // Assign to first DRS (which is 'draft')
        $this->drsService->assignShipments($drs1, [$shipment->id]);

        // Attempt to assign to a second DRS
        $drs2 = $this->drsService->createDrs([
            'driver_id' => $this->driver->id,
            'branch_id' => $this->branch->id,
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("is already assigned to an active DRS");

        $this->drsService->assignShipments($drs2, [$shipment->id]);
    }

    public function test_dispatch_drs_transitions_status_and_logs_history()
    {
        $drs = $this->drsService->createDrs([
            'driver_id' => $this->driver->id,
            'branch_id' => $this->branch->id,
        ]);

        $status = LkpStatus::firstOrCreate(['code' => 'READY_FOR_DELIVERY'], ['name' => 'Ready For Delivery', 'type' => 'GENERAL']);
        $shipment = Shipment::factory()->create(['status_id' => $status->id]);
        
        $this->drsService->assignShipments($drs, [$shipment->id]);
        $this->drsService->dispatchDrs($drs);

        $this->assertEquals('dispatched', $drs->fresh()->status);
        $this->assertTrue(TrackingHistory::where('shipment_id', $shipment->id)->where('remarks', 'like', '%Assigned to driver%')->exists());
    }

    public function test_close_drs_validates_terminal_states()
    {
        $drs = $this->drsService->createDrs([
            'driver_id' => $this->driver->id,
            'branch_id' => $this->branch->id,
        ]);

        $status = LkpStatus::firstOrCreate(['code' => 'READY_FOR_DELIVERY'], ['name' => 'Ready For Delivery', 'type' => 'GENERAL']);
        $shipment = Shipment::factory()->create(['status_id' => $status->id]);
        
        $this->drsService->assignShipments($drs, [$shipment->id]);
        $this->drsService->dispatchDrs($drs);

        // Shipment is now 'Out for Delivery'. Should throw exception on close.
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("1 shipments are still pending final status");

        $this->drsService->closeDrs($drs);
    }

    public function test_close_drs_calculates_all_5_metrics_correctly()
    {
        $drs = $this->drsService->createDrs([
            'driver_id' => $this->driver->id,
            'branch_id' => $this->branch->id,
        ]);

        $status = LkpStatus::firstOrCreate(['code' => 'READY_FOR_DELIVERY'], ['name' => 'Ready For Delivery', 'type' => 'GENERAL']);
        
        $shipments = Shipment::factory()->count(3)->create(['status_id' => $status->id]);
        
        $payload = [];
        foreach($shipments as $s) {
            $payload[] = ['shipment_id' => $s->id];
        }

        $this->drsService->assignShipments($drs, $payload);
        $this->drsService->dispatchDrs($drs);

        // Update shipment statuses manually
        $delivered = LkpStatus::firstOrCreate(['code' => 'DELIVERED'], ['name' => 'Delivered', 'type' => 'GENERAL']);
        $ndr = LkpStatus::firstOrCreate(['code' => 'NDR'], ['name' => 'NDR', 'type' => 'GENERAL']);
        $rto = LkpStatus::firstOrCreate(['code' => 'RTO'], ['name' => 'RTO', 'type' => 'GENERAL']);

        $shipments[0]->update(['status_id' => $delivered->id]);
        $shipments[1]->update(['status_id' => $ndr->id]);
        $shipments[2]->update(['status_id' => $rto->id]);

        $this->drsService->closeDrs($drs);
        $drs->refresh();

        $this->assertEquals('closed', $drs->status);
        $this->assertEquals(3, $drs->total_shipments);
        $this->assertEquals(1, $drs->delivered_count);
        $this->assertEquals(1, $drs->undelivered_count);
        $this->assertEquals(1, $drs->rto_count);
        $this->assertEquals(0, $drs->pending_count);
    }
}
