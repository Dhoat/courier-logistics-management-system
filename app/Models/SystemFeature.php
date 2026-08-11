<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemFeature extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'value' => 'boolean',
        'enabled_at' => 'datetime',
    ];

    public static function isEnabled(string $key): bool
    {
        return static::where('key', $key)->value('value') ?? false;
    }
}
