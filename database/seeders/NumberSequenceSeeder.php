<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\NumberSequence;

class NumberSequenceSeeder extends Seeder
{
    public function run(): void
    {
        $sequences = [
            [
                'type' => 'AWB',
                'prefix' => 'AWB',
                'current_value' => 0,
                'pad_length' => 10,
            ],
            [
                'type' => 'MANIFEST',
                'prefix' => 'MNF',
                'current_value' => 0,
                'pad_length' => 8,
            ],
            [
                'type' => 'BAG',
                'prefix' => 'BAG',
                'current_value' => 0,
                'pad_length' => 8,
            ],
            [
                'type' => 'INVOICE',
                'prefix' => 'INV',
                'current_value' => 0,
                'pad_length' => 8,
            ],
        ];

        foreach ($sequences as $sequence) {
            NumberSequence::firstOrCreate(['type' => $sequence['type']], $sequence);
        }
    }
}
