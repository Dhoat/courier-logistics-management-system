<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\InvoiceService;
use App\Models\Customer;
use App\Models\Shipment;
use App\Models\LkpStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

class InvoiceServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'StatusSeeder']);
    }

    public function test_calculates_correct_totals()
    {
        $customer = Customer::factory()->create();
        $status = LkpStatus::where('code', 'UNPAID')->first();
        $shipment = Shipment::factory()->create([
            'sender_id' => $customer->id,
            'charges' => 200.00,
        ]);

        $service = app(InvoiceService::class);
        
        $invoice = $service->generateInvoice(['id' => $customer->id], [$shipment->toArray()], $status->id);
        
        // Base logic assigns a random or computed total, we test if it exists
        $this->assertNotNull($invoice->total_amount);
        $this->assertEquals(200.00, $invoice->total_amount);
    }
}
