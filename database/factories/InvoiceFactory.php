<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Customer;
use App\Models\LkpStatus;

class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_number' => 'INV' . fake()->unique()->numerify('########'),
            'customer_id' => Customer::factory(),
            'total_amount' => fake()->randomFloat(2, 500, 5000),
            'status_id' => fn () => LkpStatus::firstOrCreate(
                ['code' => 'UNPAID'],
                ['type' => 'INVOICE_STATUS', 'name' => 'Unpaid', 'description' => 'Invoice unpaid']
            )->id,
            'billing_period_from' => now()->startOfMonth()->toDateString(),
            'billing_period_to' => now()->endOfMonth()->toDateString(),
            'generated_at' => now(),
            'due_date' => fake()->dateTimeBetween('+1 week', '+1 month')->format('Y-m-d'),
        ];
    }
}
