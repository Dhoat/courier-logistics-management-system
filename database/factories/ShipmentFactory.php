<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Customer;
use App\Models\Branch;
use App\Models\Hub;
use App\Models\LkpStatus;
use App\Models\LkpParcelType;

class ShipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'awb_number' => 'AWB' . fake()->unique()->numerify('##########'),
            'shipment_date' => fake()->date(),
            'sender_id' => Customer::factory(),
            'receiver_name' => fake()->name(),
            'receiver_phone' => fake()->phoneNumber(),
            'receiver_address' => fake()->address(),
            'origin_branch_id' => Branch::factory(),
            'destination_branch_id' => Branch::factory(),
            'origin_hub_id' => Hub::factory(),
            'destination_hub_id' => Hub::factory(),
            'parcel_type_id' => LkpParcelType::factory(),
            'weight' => fake()->randomFloat(2, 0.5, 50),
            'dimensions' => fake()->numberBetween(10, 50) . 'x' . fake()->numberBetween(10, 50) . 'x' . fake()->numberBetween(10, 50),
            'charges' => fake()->randomFloat(2, 50, 1000),
            'status_id' => LkpStatus::factory(),
        ];
    }
}
