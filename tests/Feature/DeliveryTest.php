<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Shipment;
use App\Models\User;
use App\Services\DeliveryService;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_assign_delivery_driver()
    {
        $shipment = Shipment::factory()->create();
        $driver = User::factory()->create();

        $service = app(DeliveryService::class);
        $service->assignDeliveryStaff($shipment->id, $driver->id);
        
        $shipment->refresh();
        $this->assertEquals($driver->id, $shipment->assigned_driver_id);
    }
}
