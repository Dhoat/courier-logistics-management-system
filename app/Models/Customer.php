<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasUuids, SoftDeletes, HasFactory;

    protected $table = 'customers';

    protected $fillable = [
        'name',
        'mobile',
        'email',
        'address',
        'gst_number',
    ];

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'sender_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
