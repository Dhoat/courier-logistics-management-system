<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Driver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MigrateDriversCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'drivers:migrate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Perform Zero Downtime Migration from Users (Delivery Staff) to Drivers table.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting Zero Downtime Driver Migration...');

        // Find users with 'Delivery Staff' role. We assume role logic works via spatie or manual checks.
        // For standard Courier app, they likely have a role or we just migrate users where roles.name = 'Delivery Staff'
        // If spatie is installed: User::role('Delivery Staff')->get()
        $users = User::role('Delivery Staff')->get();

        $this->info("Found {$users->count()} legacy drivers.");

        $migrated = 0;
        $failed = 0;

        foreach ($users as $user) {
            try {
                DB::transaction(function () use ($user) {
                    // Check if already migrated
                    $existingDriver = Driver::where('legacy_user_id', $user->id)->first();
                    
                    if (!$existingDriver) {
                        $driver = Driver::create([
                            'legacy_user_id' => $user->id,
                            'employee_code' => 'DRV-' . strtoupper(Str::random(6)), // Generating random unique employee code if none exists
                            'name' => $user->name,
                            'email' => $user->email,
                            'mobile' => $user->phone ?? 'M-' . rand(1000000000, 9999999999), // Placeholder since mobile is unique and required
                            'password' => $user->password,
                            'status' => 'OFFLINE',
                        ]);

                        // Log Success
                        DB::table('driver_migration_logs')->insert([
                            'legacy_user_id' => $user->id,
                            'driver_id' => $driver->id,
                            'status' => 'MIGRATED',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // Dual-Key Update (Assignments)
                        DB::table('driver_assignments')
                            ->where('driver_id', $user->id)
                            ->update(['driver_uuid' => $driver->id]);

                        // Dual-Key Update (DRS)
                        DB::table('delivery_run_sheets')
                            ->where('driver_id', $user->id)
                            ->update(['driver_uuid' => $driver->id]);
                            
                        // Dual-Key Update (Devices)
                        DB::table('driver_devices')
                            ->where('driver_id', $user->id)
                            ->update(['driver_uuid' => $driver->id]);
                            
                        // Dual-Key Update (Locations)
                        DB::table('driver_locations')
                            ->where('driver_id', $user->id)
                            ->update(['driver_uuid' => $driver->id]);
                    }
                });
                
                $migrated++;
            } catch (\Exception $e) {
                $failed++;
                $this->error("Failed to migrate user {$user->id}: " . $e->getMessage());
                DB::table('driver_migration_logs')->insert([
                    'legacy_user_id' => $user->id,
                    'driver_id' => (string) Str::uuid(), // dummy
                    'status' => 'FAILED',
                    'details' => $e->getMessage(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $this->info("Migration Complete! Migrated: {$migrated}, Failed: {$failed}");
    }
}
