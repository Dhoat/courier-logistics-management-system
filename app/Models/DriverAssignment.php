<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class DriverAssignment extends Model
{
    use HasUuids, HasFactory;

    protected $table = 'driver_assignments';

    protected $fillable = [
        'driver_id',
        'driver_uuid',
        'assignable_type',
        'assignable_id',
        'task_type',
        'status',
        'assigned_at',
        'completed_at',
        'created_by',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Legacy Driver (User Table)
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * New Domain Driver (Drivers Table)
     */
    public function newDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'driver_uuid');
    }

    /**
     * Dual-Key Fallback Resolver
     */
    public function getResolvedDriverAttribute()
    {
        return $this->newDriver ?? $this->driver;
    }

    protected static function booted()
    {
        static::saving(function ($assignment) {
            if (empty($assignment->status)) {
                throw new \InvalidArgumentException('Driver assignment status cannot be null or empty.');
            }

            $allowedStatuses = ['ACTIVE', 'ASSIGNED', 'ACCEPTED', 'REJECTED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'];
            if (!in_array($assignment->status, $allowedStatuses)) {
                throw new \InvalidArgumentException("Invalid driver assignment status: {$assignment->status}");
            }

            if ($assignment->driver_id && !$assignment->driver_uuid) {
                $assignment->driver_uuid = \App\Models\Driver::where('legacy_user_id', $assignment->driver_id)->value('id');
            } elseif ($assignment->driver_uuid && !$assignment->driver_id) {
                $assignment->driver_id = \App\Models\Driver::where('id', $assignment->driver_uuid)->value('legacy_user_id');
            }
        });
    }

    public function assignable(): MorphTo
    {
        return $this->morphTo();
    }
}
