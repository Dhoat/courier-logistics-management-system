<?php

namespace App\Services;

use App\Models\NumberSequence;
use Illuminate\Support\Facades\DB;
use Exception;

class AWBService
{
    /**
     * Generates a unique AWB number using the number_sequences table with pessimistic locking.
     *
     * @return string
     * @throws Exception
     */
    public function generateAwbNumber(): string
    {
        return DB::transaction(function () {
            $sequence = NumberSequence::where('type', 'AWB')->lockForUpdate()->first();
            
            if (!$sequence) {
                throw new Exception("Number sequence for AWB not found in the database.");
            }

            $currentValue = $sequence->current_value + 1;
            
            // Update sequence
            $sequence->current_value = $currentValue;
            $sequence->save();

            // Format AWB
            $paddedValue = str_pad($currentValue, $sequence->pad_length, '0', STR_PAD_LEFT);
            
            $prefix = $sequence->prefix ?? '';
            $suffix = $sequence->suffix ?? '';

            return $prefix . $paddedValue . $suffix;
        });
    }
}
