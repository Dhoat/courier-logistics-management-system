<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class LkpStatusFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => 'GENERAL',
            'code' => fake()->unique()->word(),
            'name' => fake()->word(),
            'description' => fake()->sentence(),
        ];
    }
}
