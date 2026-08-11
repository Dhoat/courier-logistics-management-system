<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Manifest extends Model
{
    use HasUuids, SoftDeletes, HasFactory;

    protected $table = 'manifests';

    protected $fillable = [
        'manifest_number',
        'source_type',
        'source_id',
        'destination_type',
        'destination_id',
        'status_id',
        'created_by',
        'transport_mode',
        'vehicle_number',
        'remarks',
        'shipment_count',
        'total_weight',
        'total_cod_amount',
    ];

    public function status(): BelongsTo
    {
        return $this->belongsTo(LkpStatus::class, 'status_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function manifestShipments(): HasMany
    {
        return $this->hasMany(ManifestShipment::class);
    }

    public function source()
    {
        return $this->morphTo();
    }

    public function destination()
    {
        return $this->morphTo();
    }

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\BranchScope);
        static::addGlobalScope(new \App\Models\Scopes\HubScope);
    }
}
