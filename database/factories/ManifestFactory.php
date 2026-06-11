<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\LkpStatus;
use App\Models\User;

class ManifestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'manifest_number' => 'MNF' . fake()->unique()->numerify('########'),
            'source_type' => 'App\Models\Hub',
            'source_id' => fake()->uuid(),
            'destination_type' => 'App\Models\Hub',
            'destination_id' => fake()->uuid(),
            'status_id' => LkpStatus::factory(),
            'created_by' => User::factory(),
        ];
    }
}
