<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SecurityDepositTransaction extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
        'closing_balance' => 'decimal:2',
        'processed_at' => 'datetime',
    ];

    public function franchise()
    {
        return $this->belongsTo(Franchise::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }
}
