<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Shipment;
use App\Models\LkpStatus;
use App\Models\User;

class TrackingHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'status_id' => LkpStatus::factory(),
            'location' => fake()->city(),
            'remarks' => fake()->sentence(),
            'updated_by' => User::factory(),
        ];
    }
}
