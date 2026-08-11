<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PickupRequest extends Model
{
    use HasUuids;

    protected $table = 'pickup_requests';

    protected $fillable = [
        'shipment_id',
        'status',
        'scheduled_at',
        'completed_at',
        'pickup_address_snapshot',
        'contact_name',
        'contact_phone',
        'remarks',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\BranchScope);
        static::addGlobalScope(new \App\Models\Scopes\HubScope);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function assignments(): MorphMany
    {
        return $this->morphMany(DriverAssignment::class, 'assignable');
    }
}
