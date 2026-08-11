<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\RtoService;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\LkpStatus;
use App\Events\RtoInitiated;
use App\Enums\ShipmentStatus;
use Illuminate\Support\Facades\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RtoServiceTest extends TestCase
{
    use RefreshDatabase;

    protected RtoService $rtoService;

    protected function setUp(): void
    {
        parent::setUp();
        
        \App\Models\NumberSequence::firstOrCreate(
            ['type' => 'AWB'],
            [
                'prefix' => 'AWB',
                'current_value' => 1000,
                'pad_length' => 6,
            ]
        );

        \App\Models\SystemSetting::firstOrCreate(
            ['setting_key' => 'max_active_rto_per_shipment'],
            ['setting_value' => '1', 'group' => 'Operations']
        );

        \App\Models\SystemSetting::firstOrCreate(
            ['setting_key' => 'rto_charge_fallback_percentage'],
            ['setting_value' => '100', 'group' => 'Billing']
        );

        LkpStatus::firstOrCreate(['code' => ShipmentStatus::RTO_INITIATED->value], ['name' => 'RTO Initiated', 'type' => 'SHIPMENT']);
        LkpStatus::firstOrCreate(['code' => ShipmentStatus::RTO->value], ['name' => 'RTO', 'type' => 'SHIPMENT']);
        LkpStatus::firstOrCreate(['code' => ShipmentStatus::RTO_CANCELLED->value], ['name' => 'RTO Cancelled', 'type' => 'SHIPMENT']);

        $this->rtoService = app(RtoService::class);
    }

    public function test_successfully_creates_reverse_shipment_and_clones_correct_fields()
    {
        $sender = Customer::factory()->create();
        $origin = Branch::factory()->create();
        $destination = Branch::factory()->create();

        $parent = Shipment::factory()->create([
            'sender_id' => $sender->id,
            'receiver_name' => 'John Doe',
            'origin_branch_id' => $origin->id,
            'destination_branch_id' => $destination->id,
            'weight' => 5.5,
            'delivery_attempts' => 2,
        ]);

        $child = $this->rtoService->createReverseShipment($parent);

        $this->assertNotNull($child);
        $this->assertTrue($child->is_rto);
        $this->assertEquals($parent->id, $child->parent_shipment_id);
        $this->assertEquals($sender->id, $child->sender_id);
        $this->assertEquals('John Doe', $child->receiver_name);
        $this->assertEquals(5.5, $child->weight);
        $this->assertEquals(0, $child->delivery_attempts);
    }

    public function test_blocks_creation_if_max_rto_limit_is_reached()
    {
        $parent = Shipment::factory()->create();

        $this->rtoService->createReverseShipment($parent);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        
        $this->rtoService->createReverseShipment($parent);
    }

    public function test_reverses_origin_and_destination_branches()
    {
        $origin = Branch::factory()->create();
        $destination = Branch::factory()->create();

        $parent = Shipment::factory()->create([
            'origin_branch_id' => $origin->id,
            'destination_branch_id' => $destination->id,
        ]);

        $child = $this->rtoService->createReverseShipment($parent);

        $this->assertEquals($destination->id, $child->origin_branch_id);
        $this->assertEquals($origin->id, $child->destination_branch_id);
    }

    public function test_generates_new_awb_and_stores_parent_relationship()
    {
        $parent = Shipment::factory()->create([
            'awb_number' => 'AWB12345678'
        ]);

        $child = $this->rtoService->createReverseShipment($parent);

        $this->assertNotEmpty($child->awb_number);
        $this->assertNotEquals('AWB12345678', $child->awb_number);
        $this->assertEquals($parent->id, $child->parent_shipment_id);
    }

    public function test_triggers_rto_initiated_event()
    {
        Event::fake();

        $parent = Shipment::factory()->create();
        $child = $this->rtoService->createReverseShipment($parent);

        Event::assertDispatched(RtoInitiated::class, function ($event) use ($parent, $child) {
            return $event->parentShipment->id === $parent->id &&
                   $event->reverseShipment->id === $child->id;
        });
    }

    public function test_writes_accurate_tracking_histories_for_both_parent_and_child()
    {
        $parent = Shipment::factory()->create();
        
        $child = $this->rtoService->createReverseShipment($parent);

        $rtoParentStatusId = LkpStatus::where('code', ShipmentStatus::RTO->value)->value('id');
        $rtoInitiatedStatusId = LkpStatus::where('code', ShipmentStatus::RTO_INITIATED->value)->value('id');

        $this->assertDatabaseHas('tracking_histories', [
            'shipment_id' => $parent->id,
            'status_id' => $rtoParentStatusId,
            'remarks' => 'Converted to RTO'
        ]);

        $this->assertDatabaseHas('tracking_histories', [
            'shipment_id' => $child->id,
            'status_id' => $rtoInitiatedStatusId,
            'remarks' => 'Return to Origin Initiated'
        ]);
    }
}
