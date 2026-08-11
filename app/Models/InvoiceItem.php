<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasUuids, HasFactory;

    protected $table = 'invoice_items';

    protected $fillable = [
        'invoice_id',
        'shipment_id',
        'description',
        'quantity',
        'unit_price',
        'amount',
        'shipment_awb_snapshot',
        'customer_name_snapshot',
        'shipment_charge_snapshot',
        'rto_charge_snapshot',
        'gst_percentage_snapshot',
        'gst_amount_snapshot',
        'sender_name_snapshot',
        'receiver_name_snapshot',
        'weight_snapshot',
        'service_type_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
            'shipment_charge_snapshot' => 'decimal:2',
            'rto_charge_snapshot' => 'decimal:2',
            'gst_percentage_snapshot' => 'decimal:2',
            'gst_amount_snapshot' => 'decimal:2',
            'weight_snapshot' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
