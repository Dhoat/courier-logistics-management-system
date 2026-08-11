<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\Shipment;
use App\Models\Invoice;
use App\Models\LkpStatus;
use App\Models\SystemSetting;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\CodSettlementStatus;
use App\Enums\ShipmentStatus;
use App\Services\BillingService;
use App\Services\PaymentService;
use App\Services\CodSettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class FinanceServiceTest extends TestCase
{
    use RefreshDatabase;

    protected BillingService $billingService;
    protected PaymentService $paymentService;
    protected CodSettlementService $codSettlementService;
    protected User $customer;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->billingService = app(BillingService::class);
        $this->paymentService = app(PaymentService::class);
        $this->codSettlementService = app(CodSettlementService::class);

        \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'customer']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin']);

        $this->customer = User::factory()->create(['name' => 'Test Customer', 'email' => 'customer@test.com']);
        $this->customer->assignRole('customer');

        $this->admin = User::factory()->create(['name' => 'Admin User', 'email' => 'admin@test.com']);
        $this->admin->assignRole('admin');

        $this->seedStatusesAndSettings();
    }

    private function seedStatusesAndSettings()
    {
        $statuses = [
            ['id' => (string) Str::uuid(), 'type' => 'FINANCE', 'code' => 'GENERATED', 'name' => 'Generated'],
            ['id' => (string) Str::uuid(), 'type' => 'FINANCE', 'code' => 'PARTIALLY_PAID', 'name' => 'Partially Paid'],
            ['id' => (string) Str::uuid(), 'type' => 'FINANCE', 'code' => 'PAID', 'name' => 'Paid'],
            ['id' => (string) Str::uuid(), 'type' => 'FINANCE', 'code' => 'CANCELLED', 'name' => 'Cancelled'],
            ['id' => (string) Str::uuid(), 'type' => 'FINANCE', 'code' => 'OVERDUE', 'name' => 'Overdue'],
            ['id' => (string) Str::uuid(), 'type' => 'SHIPMENT', 'code' => 'DELIVERED', 'name' => 'Delivered'],
        ];

        foreach ($statuses as $status) {
            LkpStatus::updateOrCreate(['code' => $status['code']], $status);
        }

        SystemSetting::updateOrCreate(['setting_key' => 'gst_percentage'], ['setting_value' => '18.00']);
        SystemSetting::updateOrCreate(['setting_key' => 'default_payment_due_days'], ['setting_value' => '15']);
        SystemSetting::updateOrCreate(['setting_key' => 'customer_credit_limit_enabled'], ['setting_value' => 'true']);
        SystemSetting::updateOrCreate(['setting_key' => 'default_customer_credit_limit'], ['setting_value' => '50000.00']);
    }

    public function test_invoice_generation()
    {
        $shipment = Shipment::factory()->create([
            'sender_id' => $this->customer->id,
            'awb_number' => 'AWB123',
            'charges' => 100,
            'rto_charge' => 0,
            'shipment_date' => now(),
            'receiver_name' => 'John Doe',
            'receiver_phone' => '1234567890',
        ]);

        $invoice = $this->billingService->generateInvoice($this->customer);

        $this->assertNotNull($invoice);
        $this->assertEquals(100, $invoice->subtotal);
        $this->assertEquals(18, $invoice->gst_amount);
        $this->assertEquals(118, $invoice->total_amount);
        $this->assertEquals(118, $invoice->balance_amount);
        $this->assertEquals(0, $invoice->paid_amount);
        $this->assertEquals(InvoiceStatus::GENERATED->value, $invoice->status->code);
    }

    public function test_multiple_payments_supported()
    {
        $shipment = Shipment::factory()->create(['sender_id' => $this->customer->id, 'awb_number' => 'AWB124', 'charges' => 1000, 'shipment_date' => now(), 'receiver_name' => 'John Doe', 'receiver_phone' => '1234567890']);
        $invoice = $this->billingService->generateInvoice($this->customer);

        $totalAmount = 1180;
        $this->assertEquals($totalAmount, $invoice->total_amount);

        // Payment 1
        $payment1 = $this->paymentService->recordPayment($invoice, [
            'amount' => 500,
            'payment_method' => 'ONLINE'
        ], $this->customer);

        $invoice->refresh();
        $this->assertEquals(500, $invoice->paid_amount);
        $this->assertEquals($totalAmount - 500, $invoice->balance_amount);
        $this->assertEquals(InvoiceStatus::PARTIALLY_PAID->value, $invoice->status->code);

        // Payment 2
        $payment2 = $this->paymentService->recordPayment($invoice, [
            'amount' => $totalAmount - 500,
            'payment_method' => 'CASH'
        ], $this->customer);

        $invoice->refresh();
        $this->assertEquals($totalAmount, $invoice->paid_amount);
        $this->assertEquals(0, $invoice->balance_amount);
        $this->assertEquals(InvoiceStatus::PAID->value, $invoice->status->code);
    }

    public function test_invoice_becomes_immutable_after_paid()
    {
        $shipment = Shipment::factory()->create(['sender_id' => $this->customer->id, 'awb_number' => 'AWB125', 'charges' => 100, 'shipment_date' => now(), 'receiver_name' => 'John Doe', 'receiver_phone' => '1234567890']);
        $invoice = $this->billingService->generateInvoice($this->customer);

        $this->paymentService->recordPayment($invoice, ['amount' => 118, 'payment_method' => 'CASH'], $this->customer);

        $invoice->refresh();
        $this->assertEquals(InvoiceStatus::PAID->value, $invoice->status->code);

        $this->expectException(ValidationException::class);
        $this->paymentService->recordPayment($invoice, ['amount' => 10, 'payment_method' => 'CASH'], $this->customer);
    }

    public function test_invoice_snapshot_values_persist()
    {
        $shipment = Shipment::factory()->create(['sender_id' => $this->customer->id, 'awb_number' => 'AWB126', 'charges' => 100, 'shipment_date' => now(), 'receiver_name' => 'John Doe', 'receiver_phone' => '1234567890']);
        $invoice = $this->billingService->generateInvoice($this->customer);

        $item = $invoice->items->first();
        $this->assertEquals(100, $item->shipment_charge_snapshot);
        $this->assertEquals(18, $item->gst_percentage_snapshot);

        // Change live shipment charge and global GST
        $shipment->update(['charges' => 200]);
        SystemSetting::where('setting_key', 'gst_percentage')->update(['setting_value' => '20.00']);

        // Snapshot remains unchanged
        $item->refresh();
        $this->assertEquals(100, $item->shipment_charge_snapshot);
        $this->assertEquals(18, $item->gst_percentage_snapshot);
    }

    public function test_credit_limit_blocks_booking()
    {
        $shipment = Shipment::factory()->create(['sender_id' => $this->customer->id, 'awb_number' => 'AWB127', 'charges' => 50000, 'shipment_date' => now(), 'receiver_name' => 'John Doe', 'receiver_phone' => '1234567890']);
        $invoice = $this->billingService->generateInvoice($this->customer);

        $isOk = $this->billingService->calculateCreditLimit($this->customer);
        $this->assertFalse($isOk); // Outstanding 59000 > 50000 limit
    }

    public function test_duplicate_invoice_prevention()
    {
        $shipment = Shipment::factory()->create(['sender_id' => $this->customer->id, 'awb_number' => 'AWB128', 'charges' => 100, 'shipment_date' => now(), 'receiver_name' => 'John Doe', 'receiver_phone' => '1234567890']);
        $this->billingService->generateInvoice($this->customer);

        $invoice2 = $this->billingService->generateInvoice($this->customer);
        $this->assertNull($invoice2); // Shipment already invoiced, returns null
    }

    public function test_payment_idempotency()
    {
        $shipment = Shipment::factory()->create(['sender_id' => $this->customer->id, 'awb_number' => 'AWB129', 'charges' => 100, 'shipment_date' => now(), 'receiver_name' => 'John Doe', 'receiver_phone' => '1234567890']);
        $invoice = $this->billingService->generateInvoice($this->customer);

        $idempotencyKey = 'UNIQUE-KEY-123';

        $this->paymentService->recordPayment($invoice, [
            'amount' => 50,
            'payment_method' => 'ONLINE',
            'idempotency_key' => $idempotencyKey
        ], $this->customer);

        $this->expectException(ValidationException::class);
        $this->paymentService->recordPayment($invoice, [
            'amount' => 50,
            'payment_method' => 'ONLINE',
            'idempotency_key' => $idempotencyKey
        ], $this->customer);
    }

    public function test_payment_reversal_creates_reverse_ledger()
    {
        $shipment = Shipment::factory()->create(['sender_id' => $this->customer->id, 'awb_number' => 'AWB130', 'charges' => 100, 'shipment_date' => now(), 'receiver_name' => 'John Doe', 'receiver_phone' => '1234567890']);
        $invoice = $this->billingService->generateInvoice($this->customer);

        $payment = $this->paymentService->recordPayment($invoice, [
            'amount' => 100,
            'payment_method' => 'ONLINE'
        ], $this->customer);

        $invoice->refresh();
        $this->assertEquals(100, $invoice->paid_amount);

        $this->paymentService->reversePayment($payment, $this->admin, 'Fraudulent transaction');

        $invoice->refresh();
        $this->assertEquals(0, $invoice->paid_amount);
        $payment->refresh();
        $this->assertEquals(PaymentStatus::REVERSED->value, $payment->status);

        // Check Ledger
        $ledger = \App\Models\CustomerLedger::where('customer_id', $this->customer->id)
            ->where('reference_type', 'PAYMENT')
            ->latest('id')->first();
            
        $this->assertEquals(100, $ledger->debit); // Reversal creates debit
    }

    public function test_invoice_cancellation_audit()
    {
        $shipment = Shipment::factory()->create(['sender_id' => $this->customer->id, 'awb_number' => 'AWB131', 'charges' => 100, 'shipment_date' => now(), 'receiver_name' => 'John Doe', 'receiver_phone' => '1234567890']);
        $invoice = $this->billingService->generateInvoice($this->customer);

        $this->billingService->cancelInvoice($invoice, $this->admin, 'Duplicate entry');

        $invoice->refresh();
        $this->assertEquals(InvoiceStatus::CANCELLED->value, $invoice->status->code);
        $this->assertEquals($this->admin->id, $invoice->cancelled_by);
        $this->assertEquals('Duplicate entry', $invoice->cancellation_reason);
    }

    public function test_overdue_scheduler_updates_status()
    {
        $shipment = Shipment::factory()->create(['sender_id' => $this->customer->id, 'awb_number' => 'AWB132', 'charges' => 100, 'shipment_date' => now(), 'receiver_name' => 'John Doe', 'receiver_phone' => '1234567890']);
        $invoice = $this->billingService->generateInvoice($this->customer);

        $invoice->update(['due_date' => now()->subDays(1)]); // Make it overdue

        $this->artisan('invoices:update-overdue')->assertSuccessful();

        $invoice->refresh();
        $this->assertEquals(InvoiceStatus::OVERDUE->value, $invoice->status->code);
    }
}
