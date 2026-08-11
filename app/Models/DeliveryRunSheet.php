<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DeliveryRunSheet extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'drs_number',
        'driver_id',
        'driver_uuid',
        'branch_id',
        'status',
        'vehicle_number',
        'total_shipments',
        'delivered_count',
        'undelivered_count',
        'rto_count',
        'pending_count',
    ];

    protected $casts = [
        'total_shipments' => 'integer',
        'delivered_count' => 'integer',
        'undelivered_count' => 'integer',
        'rto_count' => 'integer',
        'pending_count' => 'integer',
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
        static::addGlobalScope(new \App\Models\Scopes\BranchScope);
        static::addGlobalScope(new \App\Models\Scopes\HubScope);

        static::saving(function ($drs) {
            if ($drs->driver_id && !$drs->driver_uuid) {
                $drs->driver_uuid = \App\Models\Driver::where('legacy_user_id', $drs->driver_id)->value('id');
            } elseif ($drs->driver_uuid && !$drs->driver_id) {
                $drs->driver_id = \App\Models\Driver::where('id', $drs->driver_uuid)->value('legacy_user_id');
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function shipments(): BelongsToMany
    {
        return $this->belongsToMany(Shipment::class, 'drs_shipments')
            ->withPivot('sequence_number')
            ->withTimestamps()
            ->orderByPivot('sequence_number', 'asc');
    }
}
