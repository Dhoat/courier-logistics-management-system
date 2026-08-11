<?php

namespace App\Services;

use Exception;

class OnDemandStateMachineService
{
    protected array $transitions = [
        'BOOKED' => ['DRIVER_ASSIGNED', 'CANCELLED'],
        'DRIVER_ASSIGNED' => ['DRIVER_ACCEPTED'],
        'DRIVER_ACCEPTED' => ['PICKED_UP'],
        'PICKED_UP' => ['EN_ROUTE'],
        'EN_ROUTE' => ['DELIVERED'],
    ];

    /**
     * Validate if a transition is allowed.
     */
    public function validateTransition(string $currentStatus, string $newStatus): void
    {
        // If status isn't changing, it's valid
        if ($currentStatus === $newStatus) {
            return;
        }

        if (!isset($this->transitions[$currentStatus])) {
            throw new Exception("State Machine Error: No transitions defined for status '{$currentStatus}'.");
        }

        if (!in_array($newStatus, $this->transitions[$currentStatus])) {
            throw new Exception("State Machine Error: Invalid transition from '{$currentStatus}' to '{$newStatus}'.");
        }
    }
}
