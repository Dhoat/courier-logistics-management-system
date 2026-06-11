<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Zone;
use App\Models\City;

class ZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            'North Zone', 'South Zone', 'East Zone', 'West Zone', 'Central Zone'
        ];

        foreach ($zones as $zoneName) {
            Zone::firstOrCreate(['name' => $zoneName], ['description' => $zoneName . ' logistics region']);
        }
    }
}
