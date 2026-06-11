<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FranchiseApplication extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'applicant_name',
        'email',
        'phone',
        'city',
        'state',
        'investment_budget',
        'additional_info',
        'status',
    ];
}
