<?php

namespace App\Services;

use App\Models\DriverAssignment;
use Illuminate\Database\Eloquent\Model;

class DriverAssignmentService
{
    /**
     * Create a new driver assignment with defaults.
     */
    public function assign(Model $assignable, array $data): DriverAssignment
    {
        if (empty($data['status'])) {
            $data['status'] = 'ACTIVE';
        }

        if (empty($data['assigned_at'])) {
            $data['assigned_at'] = now();
        }

        // Dual key mapping
        if (!empty($data['driver_id']) && empty($data['driver_uuid'])) {
            $data['driver_uuid'] = \App\Models\Driver::where('legacy_user_id', $data['driver_id'])->value('id');
        } elseif (!empty($data['driver_uuid']) && empty($data['driver_id'])) {
            $data['driver_id'] = \App\Models\Driver::where('id', $data['driver_uuid'])->value('legacy_user_id');
        }

        return $assignable->driverAssignments()->create($data);
    }
}
