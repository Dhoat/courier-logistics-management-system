<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentScan extends Model
{
    use HasUuids;

    protected $table = 'shipment_scans';

    protected $fillable = [
        'shipment_id',
        'bag_id',
        'scan_type',
        'scanned_by',
        'location_type',
        'location_id',
        'remarks',
        'scanned_at',
        'device_info',
        'request_id',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function bag(): BelongsTo
    {
        return $this->belongsTo(Bag::class);
    }

    public function scannedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }
    
    // Note: location_id could point to Branch or Hub depending on location_type.
    // A polymorphic relationship could be implemented here if needed.
}
