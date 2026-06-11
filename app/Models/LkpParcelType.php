<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class LkpParcelType extends Model
{
    use HasUuids, HasFactory;

    protected $table = 'lkp_parcel_types';

    protected $fillable = [
        'code',
        'name',
        'description',
    ];
}
