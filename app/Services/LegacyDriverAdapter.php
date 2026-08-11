<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\User;

class LegacyDriverAdapter
{
    /**
     * Resolves the Driver domain model given a User model (legacy driver).
     */
    public static function resolveFromUser(User $user): Driver
    {
        $driver = Driver::where('legacy_user_id', $user->id)->first();
        
        if (!$driver) {
            throw new \Exception("Legacy driver ID {$user->id} does not map to any active Driver domain entity.");
        }
        
        return $driver;
    }
    
    /**
     * Resolves the User model given a Driver model.
     */
    public static function resolveFromDriver(Driver $driver): User
    {
        $user = $driver->legacyUser;
        
        if (!$user) {
            throw new \Exception("Driver domain entity {$driver->id} does not map to any legacy User entity.");
        }
        
        return $user;
    }
}
