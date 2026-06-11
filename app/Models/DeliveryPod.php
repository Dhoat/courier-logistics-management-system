<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryPod extends Model
{
    use HasUuids;

    protected $table = 'delivery_pods';

    protected $fillable = [
        'shipment_id',
        'receiver_name',
        'receiver_signature_path',
        'receiver_photo_path',
        'pod_image_path',
        'delivery_remarks',
        'delivered_by',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function deliveredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }
}
