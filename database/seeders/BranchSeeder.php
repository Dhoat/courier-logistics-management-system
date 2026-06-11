<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Branch;
use App\Models\City;
use App\Models\LkpStatus;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $cities = City::all();
        $status = LkpStatus::where('code', 'PENDING')->first(); // Using default active status equivalent
        if ($cities->isEmpty() || !$status) return;

        foreach ($cities as $city) {
            Branch::factory()->count(3)->create([
                'city_id' => $city->id,
                'status_id' => $status->id,
            ]);
        }
    }
}
