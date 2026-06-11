<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Hub;
use App\Models\City;
use App\Models\LkpStatus;

class HubSeeder extends Seeder
{
    public function run(): void
    {
        $cities = City::all();
        $status = LkpStatus::where('code', 'PENDING')->first();
        if ($cities->isEmpty() || !$status) return;

        foreach ($cities as $city) {
            Hub::factory()->count(1)->create([
                'city_id' => $city->id,
                'status_id' => $status->id,
            ]);
        }
    }
}
