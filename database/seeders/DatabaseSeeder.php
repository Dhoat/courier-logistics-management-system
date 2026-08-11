<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            NumberSequenceSeeder::class,
            RolesAndPermissionsSeeder::class,
            StatusSeeder::class,
            LkpStatusesSeeder::class,
            ParcelTypeSeeder::class,
            ZoneSeeder::class,
            CitySeeder::class,
            BranchSeeder::class,
            HubSeeder::class,
            UserSeeder::class,
            DemoDataSeeder::class,
            // PerformanceDataSeeder::class, // Run manually if needed
        ]);
    }
}
