<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Invoice;
use App\Models\Shipment;

class InvoiceItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'shipment_id' => Shipment::factory(),
            'description' => fake()->sentence(),
            'amount' => fake()->randomFloat(2, 50, 500),
        ];
    }
}
