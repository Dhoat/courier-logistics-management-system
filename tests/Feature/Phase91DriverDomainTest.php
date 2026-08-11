<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Driver;
use App\Models\DeliveryRunSheet;
use App\Services\DrsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class Phase91DriverDomainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Queue::fake();
    }

    public function test_dual_key_write_consistency()
    {
        $user = User::factory()->create(['email' => 'driver1@test.com']);
        $driver = Driver::factory()->create([
            'legacy_user_id' => $user->id,
            'kyc_verified_at' => now(),
            'license_verified_at' => now(),
            'license_expiry' => now()->addYear(),
            'status' => 'ONLINE'
        ]);

        $drsService = app(DrsService::class);
        $drs = $drsService->createDrs([
            'driver_id' => $user->id, // Legay provided
            'branch_id' => 1
        ]);

        // Dual key should populate
        $this->assertEquals($driver->id, $drs->driver_uuid);
        $this->assertEquals($user->id, $drs->driver_id);
    }

    public function test_suspended_driver_cannot_be_dispatched()
    {
        $user = User::factory()->create(['email' => 'driver2@test.com']);
        $driver = Driver::factory()->create([
            'legacy_user_id' => $user->id,
            'kyc_verified_at' => now(),
            'status' => 'SUSPENDED'
        ]);

        $drsService = app(DrsService::class);
        
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Cannot assign a DRS to a suspended driver.");
        
        $drsService->createDrs([
            'driver_uuid' => $driver->id,
            'branch_id' => 1
        ]);
    }

    public function test_customer_token_cannot_access_driver_api()
    {
        $customer = \App\Models\Customer::factory()->create();
        $token = $customer->createToken('customer-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token
        ])->getJson('/api/v1/driver/tasks');

        // Should return 401 Unauthorized because guard is auth:driver
        $response->assertStatus(401);
    }

    public function test_driver_app_version_enforcement()
    {
        $user = User::factory()->create();
        $driver = Driver::factory()->create(['legacy_user_id' => $user->id]);
        $token = $driver->createToken('driver-token')->plainTextToken;

        \App\Models\SystemFeature::create([
            'key' => 'driver_app_min_version',
            'value' => true,
            'remarks' => '2.0.0'
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'App-Version' => '1.0.5'
        ])->getJson('/api/v1/driver/tasks');

        $response->assertStatus(426);
        $response->assertJsonPath('error_code', 'FORCE_UPDATE');
    }
}
