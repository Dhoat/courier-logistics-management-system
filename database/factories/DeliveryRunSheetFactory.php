<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\DeliveryRunSheet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeliveryRunSheetFactory extends Factory
{
    protected $model = DeliveryRunSheet::class;

    public function definition(): array
    {
        return [
            'drs_number' => 'DRS' . $this->faker->unique()->numerify('#####'),
            'branch_id' => Branch::factory(),
            'driver_id' => User::factory(),
            'status' => 'DISPATCHED',
            'total_shipments' => 1,
            'delivered_count' => 0,
            'undelivered_count' => 0,
            'rto_count' => 0,
            'pending_count' => 1,
        ];
    }
}
