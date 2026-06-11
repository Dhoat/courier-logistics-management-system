<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\City;
use App\Models\LkpStatus;

class HubFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'HB' . fake()->unique()->numerify('####'),
            'name' => fake()->company() . ' Hub',
            'city_id' => City::factory(),
            'address' => fake()->address(),
            'contact_number' => fake()->phoneNumber(),
            'status_id' => LkpStatus::factory(),
        ];
    }
}
