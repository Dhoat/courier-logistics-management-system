<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hub extends Model
{
    use HasUuids, SoftDeletes, HasFactory;

    protected $table = 'hubs';

    protected $fillable = [
        'code',
        'name',
        'city_id',
        'address',
        'contact_number',
        'status_id',
    ];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(LkpStatus::class, 'status_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function originShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'origin_hub_id');
    }

    public function destinationShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'destination_hub_id');
    }

    public function sourceBags(): HasMany
    {
        return $this->hasMany(Bag::class, 'source_hub_id');
    }

    public function destinationBags(): HasMany
    {
        return $this->hasMany(Bag::class, 'destination_hub_id');
    }
}
