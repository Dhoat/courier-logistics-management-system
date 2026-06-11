<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bag extends Model
{
    use HasUuids, HasFactory;

    protected $table = 'bags';

    protected $fillable = [
        'bag_number',
        'seal_number',
        'weight',
        'source_hub_id',
        'destination_hub_id',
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

    public function status(): BelongsTo
    {
        return $this->belongsTo(LkpStatus::class, 'status_id');
    }

    public function bagShipments(): HasMany
    {
        return $this->hasMany(BagShipment::class);
    }
}
