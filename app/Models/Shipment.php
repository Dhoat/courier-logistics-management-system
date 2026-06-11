<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Shipment extends Model
{
    use HasUuids, SoftDeletes, HasFactory;

    protected $table = 'shipments';

    protected $fillable = [
        'awb_number',
        'shipment_date',
        'sender_id',
        'receiver_name',
        'receiver_phone',
        'receiver_address',
        'origin_branch_id',
        'destination_branch_id',
        'origin_hub_id',
        'destination_hub_id',
        'parcel_type_id',
        'weight',
        'dimensions',
        'charges',
        'status_id',
        'assigned_driver_id',
        'assigned_at',
    ];

    protected function casts(): array
    {
        return [
            'shipment_date' => 'date',
            'weight' => 'decimal:2',
            'charges' => 'decimal:2',
            'assigned_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'sender_id');
    }

    public function originBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'origin_branch_id');
    }

    public function destinationBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'destination_branch_id');
    }

    public function originHub(): BelongsTo
    {
        return $this->belongsTo(Hub::class, 'origin_hub_id');
    }

    public function destinationHub(): BelongsTo
    {
        return $this->belongsTo(Hub::class, 'destination_hub_id');
    }

    public function parcelType(): BelongsTo
    {
        return $this->belongsTo(LkpParcelType::class, 'parcel_type_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(LkpStatus::class, 'status_id');
    }

    public function assignedDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_driver_id');
    }

    public function trackingHistories(): HasMany
    {
        return $this->hasMany(TrackingHistory::class);
    }

    public function scans(): HasMany
    {
        return $this->hasMany(ShipmentScan::class);
    }

    public function deliveryPod(): HasOne
    {
        return $this->hasOne(DeliveryPod::class);
    }

    public function manifestShipments(): HasMany
    {
        return $this->hasMany(ManifestShipment::class);
    }

    public function bagShipments(): HasMany
    {
        return $this->hasMany(BagShipment::class);
    }
}
