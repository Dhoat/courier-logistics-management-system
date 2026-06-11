<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class NumberSequence extends Model
{
    use HasUuids;

    protected $table = 'number_sequences';

    protected $fillable = [
        'type',
        'prefix',
        'suffix',
        'current_value',
        'pad_length',
    ];

    protected function casts(): array
    {
        return [
            'current_value' => 'integer',
            'pad_length' => 'integer',
        ];
    }
}
