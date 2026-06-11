<?php

namespace Tests\Integration;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\Customer;
use App\Services\InvoiceService;

class DatabaseTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'StatusSeeder']);
    }

    public function test_transaction_rolls_back_on_failure()
    {
        $customer = Customer::factory()->create();
        $service = app(InvoiceService::class);

        $initialCount = DB::table('invoices')->count();

        try {
            DB::transaction(function () use ($service, $customer) {
                $service->generateInvoice($customer->id, []);
                throw new \Exception('Force Rollback');
            });
        } catch (\Exception $e) {
            // Expected
        }

        $finalCount = DB::table('invoices')->count();
        $this->assertEquals($initialCount, $finalCount);
    }
}
