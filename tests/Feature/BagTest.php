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

        $service = app(BagService::class);
        $service->sealBag($bag->id, $status->id, 'SEAL123');
        
        $bag->refresh();
        $this->assertEquals('SEAL123', $bag->seal_number);
    }
}
