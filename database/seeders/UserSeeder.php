<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure roles exist (should run after RolesAndPermissionsSeeder)
        $superAdmin = User::firstOrCreate(['email' => 'admin@courier.test'], [
            'name' => 'Super Admin',
            'password' => Hash::make('password'),
        ]);
        if(Role::where('name', 'Super Admin')->exists()){
            $superAdmin->assignRole('Super Admin');
        }

        $hubManager = User::firstOrCreate(['email' => 'hub@courier.test'], [
            'name' => 'Hub Manager',
            'password' => Hash::make('password'),
        ]);
        if(Role::where('name', 'Hub Manager')->exists()){
            $hubManager->assignRole('Hub Manager');
        }

        $deliveryDriver = User::firstOrCreate(['email' => 'driver@courier.test'], [
            'name' => 'Test Driver',
            'password' => Hash::make('password'),
        ]);
        if(Role::where('name', 'Delivery Staff')->exists()){
            $deliveryDriver->assignRole('Delivery Staff');
        }

        // Create 20 random drivers
        $driverRole = Role::where('name', 'Delivery Staff')->first();
        if ($driverRole) {
            $drivers = User::factory()->count(20)->create();
            foreach ($drivers as $driver) {
                $driver->assignRole($driverRole);
            }
        }
    }
}
