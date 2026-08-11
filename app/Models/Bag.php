<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bag extends Model
{
    use HasUuids, SoftDeletes, HasFactory;

    protected $table = 'bags';

    protected $fillable = [
        'bag_number',
        'seal_number',
        'weight',
        'source_hub_id',
        'destination_hub_id',
        'source_type',
        'source_id',
        'destination_type',
        'destination_id',
        'shipment_count',
        'total_weight',
        'total_cod_amount',
        'created_by',
        'status_id',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
        ];
    }

    public function sourceHub(): BelongsTo
    {
        return $this->belongsTo(Hub::class, 'source_hub_id');
    }

    public function destinationHub(): BelongsTo
    {
        return $this->belongsTo(Hub::class, 'destination_hub_id');
    }

    public function source()
    {
        return $this->morphTo();
    }

    public function destination()
    {
        return $this->morphTo();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(LkpStatus::class, 'status_id');
    }

    public function bagShipments(): HasMany
    {
        return $this->hasMany(BagShipment::class);
    }

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\BranchScope);
        static::addGlobalScope(new \App\Models\Scopes\HubScope);
    }
}
