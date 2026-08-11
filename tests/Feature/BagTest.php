<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Bag;
use App\Models\Shipment;
use App\Services\BagService;
use App\Models\LkpStatus;

class BagTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'StatusSeeder']);
    }

    public function test_can_seal_bag()
    {
        $status = LkpStatus::where('code', 'IN_TRANSIT')->first();
        $bag = Bag::factory()->create();

        // Create manifested shipment
        $manifestedStatus = LkpStatus::where('code', 'MANIFESTED')->first()
            ?? LkpStatus::factory()->create(['code' => 'MANIFESTED', 'type' => 'SHIPMENT_STATUS']);
        $shipment = Shipment::factory()->create(['status_id' => $manifestedStatus->id]);

        $service = app(BagService::class);
        $service->addShipmentsToBag($bag->id, [$shipment->id]);
        
        $service->sealBag($bag->id, $status->id, 'SEAL123');
        
        $bag->refresh();
        $this->assertEquals('SEAL123', $bag->seal_number);
    }
}
