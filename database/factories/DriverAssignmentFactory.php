<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;
use App\Models\Driver;
use App\Models\Shipment;

class DriverAssignmentFactory extends Factory
{
    public function definition(): array
    {
        $driverId = User::factory()->create()->id;
        $driverUuid = Driver::where('legacy_user_id', $driverId)->value('id') 
            ?? Driver::factory()->create(['legacy_user_id' => $driverId])->id;

        return [
            'driver_id' => $driverId,
            'driver_uuid' => $driverUuid,
            'assignable_type' => Shipment::class,
            'assignable_id' => Shipment::factory(),
            'task_type' => 'DELIVERY',
            'status' => 'ACTIVE',
            'assigned_at' => now(),
        ];
    }
}
