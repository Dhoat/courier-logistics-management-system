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
            'status_id' => LkpStatus::factory(),
            'issue_date' => fake()->date(),
            'due_date' => fake()->dateTimeBetween('+1 week', '+1 month')->format('Y-m-d'),
        ];
    }
}
