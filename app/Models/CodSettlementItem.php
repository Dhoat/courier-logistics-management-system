<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodSettlementItem extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'settlement_id',
        'shipment_id',
        'cod_amount',
        'charges',
        'net_amount',
    ];

    protected function casts(): array
    {
        return [
            'cod_amount' => 'decimal:2',
            'charges' => 'decimal:2',
            'net_amount' => 'decimal:2',
        ];
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(CodSettlement::class, 'settlement_id');
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
