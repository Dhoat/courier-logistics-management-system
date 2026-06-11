<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class LkpStatus extends Model
{
    use HasUuids, HasFactory;

    protected $table = 'lkp_statuses';

    protected $fillable = [
        'type',
        'code',
        'name',
        'description',
    ];
}
