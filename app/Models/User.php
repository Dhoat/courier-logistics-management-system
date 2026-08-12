<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasUuids, Notifiable, SoftDeletes, HasRoles, HasFactory;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'branch_id',
        'hub_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasRole('Super Admin') || $this->roles()->exists();
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function hub(): BelongsTo
    {
        return $this->belongsTo(Hub::class);
    }

    public function updatedTrackingHistories(): HasMany
    {
        return $this->hasMany(TrackingHistory::class, 'updated_by');
    }

    public function shipmentScans(): HasMany
    {
        return $this->hasMany(ShipmentScan::class, 'scanned_by');
    }

    public function createdManifests(): HasMany
    {
        return $this->hasMany(Manifest::class, 'created_by');
    }

    public function deliveredPods(): HasMany
    {
        return $this->hasMany(DeliveryPod::class, 'delivered_by');
    }
}
