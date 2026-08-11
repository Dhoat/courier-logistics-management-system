<?php

namespace Tests\Unit;

use App\Enums\NdrAction;
use App\Enums\NdrStatus;
use App\Enums\ShipmentStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\DeliveryRunSheet;
use App\Models\LkpNdrReason;
use App\Models\LkpParcelType;
use App\Models\LkpStatus;
use App\Models\Ndr;
use App\Models\NumberSequence;
use App\Models\Shipment;
use App\Models\User;
use App\Services\DrsService;
use App\Services\NdrService;
use App\Services\SystemSettingService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NdrServiceTest extends TestCase
{
    use RefreshDatabase;

    protected NdrService $ndrService;
    protected User $driver;
    protected User $support;
    protected Shipment $shipment;
    protected LkpNdrReason $reason;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        
        $this->ndrService = app(NdrService::class);
        
        $this->driver = User::factory()->create();
        $this->driver->assignRole('Delivery Staff');

        $this->support = User::factory()->create();
        $this->support->assignRole('Customer Support');

        $branch = Branch::factory()->create();
        $customer = Customer::factory()->create();
        $parcelType = LkpParcelType::firstOrCreate(['code' => 'DOC'], ['name' => 'Document']);
        $status = LkpStatus::firstOrCreate(['code' => ShipmentStatus::READY_FOR_DELIVERY->value], ['name' => 'Ready For Delivery', 'type' => 'SHIPMENT']);

        $this->shipment = Shipment::factory()->create([
            'status_id' => $status->id,
            'origin_branch_id' => $branch->id,
            'destination_branch_id' => $branch->id,
            'sender_id' => $customer->id,
            'parcel_type_id' => $parcelType->id,
            'assigned_driver_id' => $this->driver->id,
            'delivery_attempts' => 0,
        ]);

        $this->reason = LkpNdrReason::firstOrCreate(
            ['code' => 'CUST_UNAVAILABLE'],
            ['name' => 'Customer Not Available']
        );

        DB::table('system_settings')->updateOrInsert(
            ['setting_key' => 'max_delivery_attempts'],
            ['id' => \Illuminate\Support\Str::uuid()->toString(), 'setting_value' => '3', 'group' => 'Operations']
        );

        NumberSequence::firstOrCreate(
            ['type' => 'AWB'],
            [
                'prefix' => 'AWB',
                'current_value' => 0,
                'padding' => 8,
            ]
        );
    }

    public function test_attempt_counter_increments_on_ndr_creation()
    {
        $this->actingAs($this->driver);
        
        $ndr = $this->ndrService->logNdr($this->shipment, [
            'reason_id' => $this->reason->id,
            'remarks' => 'Door closed',
        ]);

        $this->shipment->refresh();

        $this->assertEquals(1, $this->shipment->delivery_attempts);
        $this->assertNotNull($this->shipment->last_attempt_at);
        $this->assertEquals(ShipmentStatus::NDR->value, $this->shipment->status->code);
    }

    public function test_shipment_cannot_have_multiple_active_ndrs()
    {
        $this->actingAs($this->driver);
        
        $this->ndrService->logNdr($this->shipment, ['reason_id' => $this->reason->id]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Shipment already has an active NDR.');

        $this->ndrService->logNdr($this->shipment, ['reason_id' => $this->reason->id]);
    }

    public function test_reason_snapshot_persists_current_values()
    {
        $this->actingAs($this->driver);
        
        $ndr = $this->ndrService->logNdr($this->shipment, ['reason_id' => $this->reason->id]);

        $this->assertEquals('CUST_UNAVAILABLE', $ndr->reason_code_snapshot);
        $this->assertEquals('Customer Not Available', $ndr->reason_name_snapshot);

        // Modify the dictionary
        $this->reason->update(['name' => 'Customer Not Home']);

        $ndr->refresh();
        $this->assertEquals('Customer Not Available', $ndr->reason_name_snapshot, 'Snapshot must not change');
    }

    public function test_driver_can_only_view_own_ndrs()
    {
        $ndr1 = Ndr::factory()->create(['driver_id' => $this->driver->id]);
        
        $otherDriver = User::factory()->create();
        $otherDriver->assignRole('Delivery Staff');
        $ndr2 = Ndr::factory()->create(['driver_id' => $otherDriver->id]);

        $this->actingAs($this->driver);
        
        $policy = new \App\Policies\NdrPolicy();
        
        $this->assertTrue($policy->view($this->driver, $ndr1));
        $this->assertFalse($policy->view($this->driver, $ndr2));
    }

    public function test_customer_support_can_resolve_ndr_to_reattempt()
    {
        $this->actingAs($this->driver);
        $ndr = $this->ndrService->logNdr($this->shipment, ['reason_id' => $this->reason->id]);

        $this->actingAs($this->support);
        $resolvedNdr = $this->ndrService->resolveNdr($ndr, NdrAction::REATTEMPT, ['action_remarks' => 'Customer confirmed presence tomorrow']);

        $this->assertEquals(NdrStatus::RESOLVED, $resolvedNdr->status);
        $this->assertEquals($this->support->id, $resolvedNdr->resolved_by);
        
        $this->shipment->refresh();
        $this->assertEquals(ShipmentStatus::READY_FOR_DELIVERY->value, $this->shipment->status->code);
    }

    public function test_dynamic_max_attempts_limit_retrieval()
    {
        DB::table('system_settings')->where('setting_key', 'max_delivery_attempts')->update(['setting_value' => '1']);
        
        $this->actingAs($this->driver);
        $ndr = $this->ndrService->logNdr($this->shipment, ['reason_id' => $this->reason->id]); // 1 attempt

        $this->actingAs($this->support);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Override reason is required when attempts exceed maximum limit.');

        // This will fail because max_attempts is 1, and we have 1 attempt, so we need an override reason.
        $this->ndrService->resolveNdr($ndr, NdrAction::REATTEMPT, []);
    }

    public function test_maximum_attempt_limit_enforcement()
    {
        $this->shipment->update(['delivery_attempts' => 3]);

        $ndr = Ndr::factory()->create([
            'shipment_id' => $this->shipment->id,
            'status' => NdrStatus::OPEN,
        ]);

        $this->actingAs($this->support);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Override reason is required when attempts exceed maximum limit.');

        $this->ndrService->resolveNdr($ndr, NdrAction::REATTEMPT, []);
    }

    public function test_customer_support_override_audit_logged()
    {
        $this->shipment->update(['delivery_attempts' => 3]);

        $ndr = Ndr::factory()->create([
            'shipment_id' => $this->shipment->id,
            'status' => NdrStatus::OPEN,
        ]);

        $this->actingAs($this->support);

        $resolvedNdr = $this->ndrService->resolveNdr($ndr, NdrAction::REATTEMPT, [
            'override_reason' => 'Manager approved 4th attempt',
        ]);

        $this->assertTrue($resolvedNdr->override_attempt_limit);
        $this->assertEquals('Manager approved 4th attempt', $resolvedNdr->override_reason);
        $this->assertEquals($this->support->id, $resolvedNdr->override_by);
        $this->assertNotNull($resolvedNdr->override_at);
    }

    public function test_customer_support_rto_conversion_audit_logged()
    {
        $ndr = Ndr::factory()->create([
            'shipment_id' => $this->shipment->id,
            'status' => NdrStatus::OPEN,
        ]);

        $this->actingAs($this->support);

        $resolvedNdr = $this->ndrService->resolveNdr($ndr, NdrAction::RTO, [
            'rto_reason' => 'Customer refused twice.',
        ]);

        $this->assertEquals(NdrStatus::CONVERTED_TO_RTO, $resolvedNdr->status);
        $this->assertEquals('Customer refused twice.', $resolvedNdr->rto_reason);
        $this->assertEquals($this->support->id, $resolvedNdr->converted_to_rto_by);
        $this->assertNotNull($resolvedNdr->converted_to_rto_at);

        $this->shipment->refresh();
        $this->assertEquals(ShipmentStatus::RTO->value, $this->shipment->status->code);
    }

    public function test_ndr_creation_updates_drs_metrics()
    {
        $drs = DeliveryRunSheet::factory()->create();
        $this->shipment->deliveryRunSheets()->attach($drs->id, [
            'id' => \Illuminate\Support\Str::uuid()->toString(),
            'sequence_number' => 1
        ]);

        $this->actingAs($this->driver);
        
        $this->ndrService->logNdr($this->shipment, ['reason_id' => $this->reason->id]);

        $drs->refresh();
        $this->assertEquals(1, $drs->undelivered_count);
        $this->assertEquals(0, $drs->pending_count);
    }
}
