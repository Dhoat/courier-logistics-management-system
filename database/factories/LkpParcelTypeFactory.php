<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class LkpParcelTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->word(),
            'name' => fake()->word(),
            'description' => fake()->sentence(),
        ];
    }
}
