<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
        'weight_unit',
        'dimensions',
        'charges',
        'status_id',
        'assigned_driver_id',
        'assigned_at',
        'rate_card_id',
        'calculated_freight',
        'fuel_surcharge',
        'cod_surcharge',
        'total_charges',
        'delivery_attempts',
        'last_attempt_at',
        'parent_shipment_id',
        'is_rto',
        'rto_charge',
        'delivery_otp_hash',
        'otp_generated_at',
        'otp_expires_at',
        'otp_verified_at',
        'delivered_at',
        'signature_path',
        'photo_path',
        'delivery_latitude',
        'delivery_longitude',
        'gps_accuracy',
        'delivery_proof_type',
        'pod_generated_at',
        'sender_type',
        'sender_name_snapshot',
        'sender_phone_snapshot',
        'sender_email_snapshot',
        'sender_address_snapshot',
        'sender_gst_snapshot',
        'booking_source',
        'walkin_converted_at',
    ];

    protected function casts(): array
    {
        return [
            'shipment_date' => 'date',
            'weight' => 'decimal:3',
            'charges' => 'decimal:2',
            'calculated_freight' => 'decimal:2',
            'fuel_surcharge' => 'decimal:2',
            'cod_surcharge' => 'decimal:2',
            'total_charges' => 'decimal:2',
            'assigned_at' => 'datetime',
            'last_attempt_at' => 'datetime',
            'delivery_attempts' => 'integer',
            'is_rto' => 'boolean',
            'rto_charge' => 'decimal:2',
            'otp_generated_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'otp_verified_at' => 'datetime',
            'delivered_at' => 'datetime',
            'pod_generated_at' => 'datetime',
            'delivery_latitude' => 'decimal:8',
            'delivery_longitude' => 'decimal:8',
            'gps_accuracy' => 'decimal:2',
            'walkin_converted_at' => 'datetime',
            'sender_type' => \App\Enums\SenderType::class,
            'booking_source' => \App\Enums\BookingSource::class,
            'weight_unit' => \App\Enums\WeightUnit::class,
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

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function deliveryRunSheets(): BelongsToMany
    {
        return $this->belongsToMany(DeliveryRunSheet::class, 'drs_shipments')
            ->withPivot('sequence_number')
            ->withTimestamps();
    }

    public function ndrs(): HasMany
    {
        return $this->hasMany(Ndr::class);
    }

    public function parentShipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'parent_shipment_id');
    }

    public function childShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'parent_shipment_id');
    }

    public function driverAssignments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DriverAssignment::class, 'assignable');
    }

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\BranchScope);
        static::addGlobalScope(new \App\Models\Scopes\HubScope);
    }
}
