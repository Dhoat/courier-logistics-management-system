<?php

namespace Database\Factories;

use App\Enums\NdrStatus;
use App\Models\LkpNdrReason;
use App\Models\Ndr;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class NdrFactory extends Factory
{
    protected $model = Ndr::class;

    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'driver_id' => User::factory(),
            'reason_id' => LkpNdrReason::factory(),
            'status' => NdrStatus::OPEN,
            'reason_code_snapshot' => $this->faker->word,
            'reason_name_snapshot' => $this->faker->word,
        ];
    }
}
