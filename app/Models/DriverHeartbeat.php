<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DriverHeartbeat extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'captured_at' => 'datetime',
        'battery_level' => 'integer',
    ];
}
