<?php

namespace App\Services;

use App\Models\Driver;
use App\Exceptions\BusinessException;
use Illuminate\Support\Facades\DB;

class DriverStateMachineService
{
    private const ALLOWED_TRANSITIONS = [
        'OFFLINE' => ['ONLINE', 'SUSPENDED'],
        'ONLINE' => ['OFFLINE', 'BUSY', 'ON_BREAK', 'AUTO_OFFLINE', 'SUSPENDED'],
        'BUSY' => ['ONLINE', 'SUSPENDED'], // Can only go back to ONLINE when tasks are done
        'ON_BREAK' => ['ONLINE', 'OFFLINE', 'SUSPENDED'],
        'AUTO_OFFLINE' => ['ONLINE', 'SUSPENDED'],
        'SUSPENDED' => ['OFFLINE'], // Must be unsuspended by Admin
    ];

    /**
     * Transition a driver's state.
     */
    public function transition(Driver $driver, string $newState): void
    {
        $currentState = $driver->status;

        if ($currentState === $newState) {
            return;
        }

        if (!isset(self::ALLOWED_TRANSITIONS[$currentState]) || !in_array($newState, self::ALLOWED_TRANSITIONS[$currentState])) {
            throw new BusinessException(
                "Invalid driver state transition from {$currentState} to {$newState}.",
                'ERR_INVALID_STATE_TRANSITION',
                ['current_state' => $currentState, 'requested_state' => $newState],
                400
            );
        }

        // Apply transition
        $driver->status = $newState;
        
        if ($newState === 'ONLINE' || $newState === 'BUSY') {
            $driver->is_online = true;
        } else {
            $driver->is_online = false;
        }

        $driver->save();

        // Dispatch domain events via afterCommit
        DB::afterCommit(function () use ($driver, $newState) {
            if ($newState === 'ONLINE') {
                event(new \App\Events\DriverOnline($driver));
            } elseif (in_array($newState, ['OFFLINE', 'AUTO_OFFLINE'])) {
                event(new \App\Events\DriverOffline($driver));
            }
        });
    }
}
