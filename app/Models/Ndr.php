<?php

namespace App\Models;

use App\Enums\NdrAction;
use App\Enums\NdrStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ndr extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'ndrs';

    protected $fillable = [
        'shipment_id',
        'delivery_run_sheet_id',
        'driver_id',
        'reason_id',
        'remarks',
        'status',
        'action_taken',
        'action_remarks',
        'resolved_by',
        'customer_visible',
        'customer_visible_remarks',
        'reason_code_snapshot',
        'reason_name_snapshot',
        'override_attempt_limit',
        'override_reason',
        'override_by',
        'override_at',
        'converted_to_rto_at',
        'converted_to_rto_by',
        'rto_reason',
    ];

    protected $casts = [
        'status' => NdrStatus::class,
        'action_taken' => NdrAction::class,
        'customer_visible' => 'boolean',
        'override_attempt_limit' => 'boolean',
        'override_at' => 'datetime',
        'converted_to_rto_at' => 'datetime',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function deliveryRunSheet(): BelongsTo
    {
        return $this->belongsTo(DeliveryRunSheet::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function reason(): BelongsTo
    {
        return $this->belongsTo(LkpNdrReason::class, 'reason_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function overrideBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'override_by');
    }

    public function convertedToRtoBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_to_rto_by');
    }
}
