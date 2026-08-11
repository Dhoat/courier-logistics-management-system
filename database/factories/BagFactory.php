<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Hub;
use App\Models\LkpStatus;

class BagFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bag_number' => 'BAG' . fake()->unique()->numerify('########'),
            'seal_number' => 'SEAL' . fake()->unique()->numerify('######'),
            'weight' => fake()->randomFloat(2, 5, 100),
            'source_hub_id' => Hub::factory(),
            'destination_hub_id' => Hub::factory(),
            'status_id' => fn () => LkpStatus::firstOrCreate(
                ['code' => 'OPEN'],
                ['type' => 'BAG_STATUS', 'name' => 'Open', 'description' => 'Open Bag']
            )->id,
        ];
    }
}
