<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Shipment;
use App\Models\LkpStatus;
use App\Services\InvoiceService;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'StatusSeeder']);
    }

    public function test_can_generate_invoice()
    {
        $customer = Customer::factory()->create();
        $status = LkpStatus::where('code', 'UNPAID')->first();
        $shipment = Shipment::factory()->create([
            'sender_id' => $customer->id,
            'charges' => 150.00,
        ]);

        $service = app(InvoiceService::class);
        $invoice = $service->generateInvoice(['id' => $customer->id], [$shipment->toArray()], $status->id);
        
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'customer_id' => $customer->id,
        ]);
        
        $this->assertNotNull($invoice->invoice_number);
    }
}
