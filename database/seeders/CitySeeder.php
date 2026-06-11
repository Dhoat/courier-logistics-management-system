<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\City;
use App\Models\Zone;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        $zones = Zone::all();
        if ($zones->isEmpty()) return;

        $cities = ['Mumbai', 'Delhi', 'Bangalore', 'Hyderabad', 'Ahmedabad', 'Chennai', 'Kolkata', 'Surat', 'Pune', 'Jaipur'];

        foreach ($cities as $cityName) {
            City::firstOrCreate(['name' => $cityName], [
                'zone_id' => $zones->random()->id,
                'state' => 'State of ' . $cityName,
            ]);
        }
    }
}
