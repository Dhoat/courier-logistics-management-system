<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class RateCard extends Model
{
    use HasUuids, LogsActivity;

    protected $table = 'rate_cards';

    protected $fillable = [
        'customer_id',
        'service_type_id',
        'origin_zone_id',
        'destination_zone_id',
        'weight_slab_min',
        'weight_slab_max',
        'base_rate',
        'additional_weight_rate',
        'effective_from',
        'effective_to',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'weight_slab_min' => 'decimal:2',
            'weight_slab_max' => 'decimal:2',
            'base_rate' => 'decimal:2',
            'additional_weight_rate' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(LkpServiceType::class, 'service_type_id');
    }

    public function originZone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'origin_zone_id');
    }

    public function destinationZone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'destination_zone_id');
    }

    public function surcharges(): HasMany
    {
        return $this->hasMany(RateCardSurcharge::class);
    }
}
