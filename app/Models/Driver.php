<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Driver extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUuids, SoftDeletes, Notifiable;

    protected $guarded = [];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'is_online' => 'boolean',
        'last_seen_at' => 'datetime',
        'license_expiry' => 'date',
        'license_verified_at' => 'datetime',
        'kyc_verified_at' => 'datetime',
        'background_verified_at' => 'datetime',
        'rating' => 'decimal:2',
    ];

    public function legacyUser()
    {
        return $this->belongsTo(User::class, 'legacy_user_id');
    }
}
