<?php

namespace App\Services;

use Exception;

class ShipmentStateMachineService
{
    protected array $transitions = [
        'PENDING' => ['BOOKED'],
        'BOOKED' => ['PICKUP_ASSIGNED', 'CANCELLED'],
        'PICKUP_ASSIGNED' => ['PICKED_UP'],
        'PICKED_UP' => ['MANIFESTED'],
        'MANIFESTED' => ['BAGGED'],
        'BAGGED' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['ARRIVED_AT_DESTINATION'],
        'ARRIVED_AT_DESTINATION' => ['OUT_FOR_DELIVERY'],
        'OUT_FOR_DELIVERY' => ['DELIVERED', 'NDR'],
        'NDR' => ['REATTEMPT', 'RTO'],
        'REATTEMPT' => ['OUT_FOR_DELIVERY'],
        'RTO' => ['RTO_IN_TRANSIT'],
        'RTO_IN_TRANSIT' => ['RTO_DELIVERED'],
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
