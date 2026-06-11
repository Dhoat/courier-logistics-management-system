<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RateCard extends Model
{
    use HasUuids;

    protected $table = 'rate_cards';

    protected $fillable = [
        'service_type_id',
        'zone_id',
        'weight_slab_min',
        'weight_slab_max',
        'rate',
    ];

    protected function casts(): array
    {
        return [
            'weight_slab_min' => 'decimal:2',
            'weight_slab_max' => 'decimal:2',
            'rate' => 'decimal:2',
        ];
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(LkpParcelType::class, 'service_type_id');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}
