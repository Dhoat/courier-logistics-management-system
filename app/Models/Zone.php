<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zone extends Model
{
    use HasUuids, SoftDeletes, HasFactory;

    protected $table = 'zones';

    protected $fillable = [
        'name',
        'description',
    ];

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
    
    public function rateCards(): HasMany
    {
        return $this->hasMany(RateCard::class);
    }
}
