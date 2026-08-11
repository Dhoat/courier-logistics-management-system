<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CodSettlement extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'customer_id',
        'settlement_number',
        'amount_collected',
        'amount_payable',
        'status',
        'settled_at',
        'currency_code',
    ];

    protected function casts(): array
    {
        return [
            'amount_collected' => 'decimal:2',
            'amount_payable' => 'decimal:2',
            'settled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CodSettlementItem::class, 'settlement_id');
    }
}
