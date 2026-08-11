<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DriverLocation extends Model
{
    protected $guarded = [];
    
    public $timestamps = false; // Using custom created_at/captured_at logic
}
