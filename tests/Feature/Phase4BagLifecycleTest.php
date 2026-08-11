<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\Bag;
use App\Models\User;
use App\Models\Branch;
use App\Models\Hub;
use App\Models\AuditLog;
use App\Models\TrackingHistory;
use App\Services\BagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StatusSeeder;
use Database\Seeders\NumberSequenceSeeder;

class Phase4BagLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected BagService $bagService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(StatusSeeder::class);
        $this->seed(NumberSequenceSeeder::class);

        $this->bagService = app(BagService::class);
    }

    public function test_bag_number_generation()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $hub = Hub::factory()->create();
        $branch = Branch::factory()->create();

        $bag = $this->bagService->createBag([
            'source_type' => Hub::class,
            'source_id' => $hub->id,
            'destination_type' => Branch::class,
            'destination_id' => $branch->id,
            'created_by' => $admin->id,
        ]);

        $this->assertNotNull($bag->bag_number);
        $this->assertStringStartsWith('BAG', $bag->bag_number);
        $this->assertEquals('OPEN', $bag->status->code);
    }

    public function test_cannot_add_non_manifested_shipment()
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $hub = Hub::factory()->create();
        $bag = $this->bagService->createBag([
            'source_type' => Hub::class,
            'source_id' => $hub->id,
            'destination_type' => Hub::class,
            'destination_id' => $hub->id,
        ]);

        $statusBooked = \App\Models\LkpStatus::where('code', 'BOOKED')->first();
        $shipment = Shipment::factory()->create(['status_id' => $statusBooked->id]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Only MANIFESTED shipments can be added.");

        $this->bagService->addShipmentsToBag($bag->id, [$shipment->id]);
    }

    public function test_state_machine_transitions_and_audits()
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $hub = Hub::factory()->create();
        $bag = $this->bagService->createBag([
            'source_type' => Hub::class,
            'source_id' => $hub->id,
            'destination_type' => Hub::class,
            'destination_id' => $hub->id,
        ]);

        $statusManifested = \App\Models\LkpStatus::where('code', 'MANIFESTED')->first();
        $shipment = Shipment::factory()->create([
            'status_id' => $statusManifested->id,
            'weight' => 5.5
        ]);

        // ADD SHIPMENT
        AuditLog::query()->delete();
        TrackingHistory::query()->delete();
        $this->bagService->addShipmentsToBag($bag->id, [$shipment->id]);
        
        $this->assertDatabaseHas('audit_logs', ['action' => 'ADD_SHIPMENT']);
        $this->assertDatabaseHas('tracking_histories', ['remarks' => "Added to Bag {$bag->bag_number}"]);
        
        $bag->refresh();
        $this->assertEquals(1, $bag->shipment_count);
        $this->assertEquals(5.5, $bag->total_weight);
        $this->assertEquals(0, $bag->total_cod_amount);
        $this->assertEquals('BAGGED', $shipment->fresh()->status->code);

        // SEAL
        AuditLog::query()->delete();
        $this->bagService->sealBag($bag->id, \App\Models\LkpStatus::where('code', 'SEALED')->first()->id, 'SEAL-123');
        $bag->refresh();
        $this->assertEquals('SEALED', $bag->status->code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'SEAL']);
        $this->assertEquals('BAGGED', $shipment->fresh()->status->code); // Should NOT change shipment status

        // DISPATCH
        AuditLog::query()->delete();
        $this->bagService->dispatchBag($bag->id, \App\Models\LkpStatus::where('code', 'DISPATCHED')->first()->id, $admin->id);
        $bag->refresh();
        $this->assertEquals('DISPATCHED', $bag->status->code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'DISPATCH']);
        $this->assertEquals('BAGGED', $shipment->fresh()->status->code);

        // RECEIVE
        AuditLog::query()->delete();
        $this->bagService->receiveBag($bag->id, \App\Models\LkpStatus::where('code', 'RECEIVED')->first()->id, $admin->id);
        $bag->refresh();
        $this->assertEquals('RECEIVED', $bag->status->code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'RECEIVE']);
        $this->assertEquals('BAGGED', $shipment->fresh()->status->code);
    }

    public function test_cancellation_tracking_logs()
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $hub = Hub::factory()->create();
        $bag = $this->bagService->createBag([
            'source_type' => Hub::class,
            'source_id' => $hub->id,
            'destination_type' => Hub::class,
            'destination_id' => $hub->id,
        ]);

        $statusManifested = \App\Models\LkpStatus::where('code', 'MANIFESTED')->first();
        $shipment = Shipment::factory()->create(['status_id' => $statusManifested->id]);

        $this->bagService->addShipmentsToBag($bag->id, [$shipment->id]);

        TrackingHistory::query()->delete();
        AuditLog::query()->delete();

        // CANCEL
        $this->bagService->cancelBag($bag->id, $admin->id);
        
        $this->assertDatabaseHas('tracking_histories', [
            'shipment_id' => $shipment->id,
            'remarks' => "Bag {$bag->bag_number} Cancelled"
        ]);
        
        $this->assertDatabaseMissing('tracking_histories', [
            'shipment_id' => $shipment->id,
            'remarks' => "Removed from Bag {$bag->bag_number}"
        ]);

        $this->assertDatabaseHas('audit_logs', ['action' => 'CANCEL']);
        
        $shipment->refresh();
        $this->assertEquals('MANIFESTED', $shipment->status->code);
    }
}
