<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BagShipment extends Model
{
    use HasUuids;

    protected $table = 'bag_shipments';

    protected $fillable = [
        'bag_id',
        'shipment_id',
    ];

    public function bag(): BelongsTo
    {
        return $this->belongsTo(Bag::class);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
