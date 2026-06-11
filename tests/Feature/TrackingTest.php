<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Shipment;
use App\Services\TrackingService;
use App\Models\LkpStatus;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'StatusSeeder']);
    }

    public function test_can_add_tracking_history()
    {
        $shipment = Shipment::factory()->create();
        $status = LkpStatus::where('code', 'IN_TRANSIT')->first();
        $user = User::factory()->create();

        $service = app(TrackingService::class);
        $tracking = $service->addTrackingUpdate(
            $shipment->id,
            $status->id,
            'Hub A',
            'Arrived at Hub',
            $user->id
        );

        $this->assertDatabaseHas('tracking_histories', [
            'shipment_id' => $shipment->id,
            'location' => 'Hub A',
            'remarks' => 'Arrived at Hub'
        ]);
    }
}
