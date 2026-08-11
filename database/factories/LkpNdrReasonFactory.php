<?php

namespace Database\Factories;

use App\Models\LkpNdrReason;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class LkpNdrReasonFactory extends Factory
{
    protected $model = LkpNdrReason::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper($this->faker->unique()->word),
            'name' => $this->faker->word,
            'description' => $this->faker->sentence,
            'is_active' => true,
        ];
    }
}
