<?php

namespace Tests\Integration;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Shipment;
use App\Models\TrackingHistory;
use App\Models\LkpStatus;
use App\Services\TrackingService;
use App\Models\User;

class TrackingSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'StatusSeeder']);
    }

    public function test_tracking_addition_syncs_shipment_status()
    {
        $shipment = Shipment::factory()->create();
        $status = LkpStatus::where('code', 'DELIVERED')->first();
        $user = User::factory()->create();

        $service = app(TrackingService::class);
        $service->addTrackingHistory($shipment->id, $status->id, 'Delivered to customer', 'Home', $user->id);

        $shipment->refresh();
        $this->assertEquals($status->id, $shipment->status_id);
    }
}
