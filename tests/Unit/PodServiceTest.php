<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Shipment;
use App\Models\LkpStatus;
use App\Models\DeliveryRunSheet;
use App\Models\User;
use App\Models\TrackingHistory;
use App\Services\PodService;
use App\Services\DrsService;
use App\Services\TrackingService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Enums\ShipmentStatus;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Policies\ShipmentPolicy;

class PodServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PodService $podService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->podService = app(PodService::class);

        LkpStatus::firstOrCreate(['code' => ShipmentStatus::DELIVERED->value], ['name' => 'Delivered', 'type' => 'GENERAL']);
        LkpStatus::firstOrCreate(['code' => ShipmentStatus::OUT_FOR_DELIVERY->value], ['name' => 'Out for Delivery', 'type' => 'GENERAL']);
    }

    public function test_generate_otp()
    {
        $status = LkpStatus::where('code', ShipmentStatus::OUT_FOR_DELIVERY->value)->first();
        $shipment = Shipment::factory()->create(['status_id' => $status->id, 'is_rto' => false]);
        
        $otp = $this->podService->generateOtp($shipment);
        
        $this->assertNotEmpty($otp);
        $this->assertEquals(6, strlen($otp));
        $this->assertTrue(Hash::check($otp, $shipment->fresh()->delivery_otp_hash));
        $this->assertNotNull($shipment->fresh()->otp_generated_at);
        $this->assertNotNull($shipment->fresh()->otp_expires_at);
    }

    public function test_verify_otp()
    {
        $status = LkpStatus::where('code', ShipmentStatus::OUT_FOR_DELIVERY->value)->first();
        $shipment = Shipment::factory()->create(['status_id' => $status->id, 'is_rto' => false]);
        
        $otp = $this->podService->generateOtp($shipment);
        
        $result = $this->podService->verifyOtp($shipment, $otp);
        
        $this->assertTrue($result);
        $this->assertNotNull($shipment->fresh()->otp_verified_at);
        
        $history = TrackingHistory::where('shipment_id', $shipment->id)->latest()->first();
        $this->assertEquals('OTP Verified', $history->remarks);
    }

    public function test_otp_expiry()
    {
        $status = LkpStatus::where('code', ShipmentStatus::OUT_FOR_DELIVERY->value)->first();
        $shipment = Shipment::factory()->create(['status_id' => $status->id, 'is_rto' => false]);
        
        $otp = $this->podService->generateOtp($shipment);
        
        // Fast forward 15 minutes
        Carbon::setTestNow(now()->addMinutes(15));
        
        $this->expectException(ValidationException::class);
        $this->podService->verifyOtp($shipment, $otp);
    }

    public function test_complete_delivery_updates_status()
    {
        $status = LkpStatus::where('code', ShipmentStatus::OUT_FOR_DELIVERY->value)->first();
        $shipment = Shipment::factory()->create(['status_id' => $status->id, 'is_rto' => false]);
        
        $otp = $this->podService->generateOtp($shipment);
        $this->podService->verifyOtp($shipment, $otp);
        
        $deliveredShipment = $this->podService->completeDelivery($shipment, [
            'delivery_proof_type' => 'OTP'
        ]);
        
        $this->assertEquals(ShipmentStatus::DELIVERED->value, $deliveredShipment->fresh()->status->code);
        $this->assertNotNull($deliveredShipment->delivered_at);
        
        $history = TrackingHistory::where('shipment_id', $shipment->id)->latest()->first();
        $this->assertEquals('Shipment Delivered', $history->remarks);
    }

    public function test_only_assigned_driver_can_deliver()
    {
        \Spatie\Permission\Models\Role::create(['name' => 'Delivery Staff']);
        
        $driver = User::factory()->create();
        $driver->assignRole('Delivery Staff');
        
        $otherDriver = User::factory()->create();
        $otherDriver->assignRole('Delivery Staff');
        
        $status = LkpStatus::where('code', 'OUT_FOR_DELIVERY')->first() 
            ?? LkpStatus::factory()->create(['code' => 'OUT_FOR_DELIVERY', 'type' => 'SHIPMENT_STATUS']);

        $shipment = Shipment::factory()->create([
            'assigned_driver_id' => $driver->id,
            'status_id' => $status->id,
            'is_rto' => false
        ]);

        $shipment->driverAssignments()->create([
            'driver_id' => $driver->id,
            'task_type' => 'DELIVERY',
            'status' => 'ACTIVE',
            'assigned_at' => now(),
        ]);
        
        $policy = new ShipmentPolicy();
        
        $this->assertTrue($policy->deliver($driver, $shipment));
        $this->assertFalse($policy->deliver($otherDriver, $shipment));
    }

    public function test_delivered_shipment_cannot_be_delivered_twice()
    {
        $deliveredStatus = LkpStatus::where('code', ShipmentStatus::DELIVERED->value)->first();
        $shipment = Shipment::factory()->create(['status_id' => $deliveredStatus->id, 'is_rto' => false]);
        
        $this->expectException(ValidationException::class);
        $this->podService->generateOtp($shipment);
    }

    public function test_rto_shipment_cannot_generate_pod()
    {
        $status = LkpStatus::where('code', ShipmentStatus::OUT_FOR_DELIVERY->value)->first();
        $shipment = Shipment::factory()->create(['status_id' => $status->id, 'is_rto' => true]);
        
        $this->expectException(ValidationException::class);
        $this->podService->generateOtp($shipment);
    }

    public function test_drs_metrics_update_after_delivery()
    {
        $status = LkpStatus::where('code', ShipmentStatus::OUT_FOR_DELIVERY->value)->first();
        $shipment = Shipment::factory()->create(['status_id' => $status->id, 'is_rto' => false]);
        
        $drs = DeliveryRunSheet::factory()->create([
            'status' => 'dispatched',
            'pending_count' => 1,
            'delivered_count' => 0,
        ]);
        
        $drs->shipments()->attach($shipment->id, ['id' => (string) \Illuminate\Support\Str::uuid(), 'sequence_number' => 1]);
        
        $otp = $this->podService->generateOtp($shipment);
        $this->podService->verifyOtp($shipment, $otp);
        $this->podService->completeDelivery($shipment, ['delivery_proof_type' => 'OTP']);
        
        $drs->refresh();
        $this->assertEquals(0, $drs->pending_count);
        $this->assertEquals(1, $drs->delivered_count);
    }

    public function test_pod_pdf_generation()
    {
        $status = LkpStatus::where('code', ShipmentStatus::DELIVERED->value)->first();
        $shipment = Shipment::factory()->create(['status_id' => $status->id, 'is_rto' => false]);
        
        $pdf = $this->podService->generatePodPdf($shipment);
        
        $this->assertNotNull($pdf);
        $this->assertNotNull($shipment->fresh()->pod_generated_at);
        
        $history = TrackingHistory::where('shipment_id', $shipment->id)->latest()->first();
        $this->assertEquals('POD Generated', $history->remarks);
    }
}
