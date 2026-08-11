<?php

namespace App\Services;

use App\Models\RateCard;
use App\Models\SystemSetting;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;

class RateCardService
{
    /**
     * Get configured volumetric divisor or fallback to 5000.
     */
    public function getVolumetricDivisor(): float
    {
        $setting = SystemSetting::where('setting_key', 'volumetric_divisor')->first();
        return $setting ? (float) $setting->setting_value : 5000.0;
    }

    /**
     * Get base currency from settings or fallback to USD.
     */
    public function getBaseCurrency(): string
    {
        $setting = SystemSetting::where('setting_key', 'base_currency')->first();
        return $setting ? $setting->setting_value : 'USD';
    }

    /**
     * Calculate volumetric weight based on divisor.
     */
    public function calculateVolumetricWeight(float $length, float $width, float $height): float
    {
        $divisor = $this->getVolumetricDivisor();
        return ($length * $width * $height) / $divisor;
    }

    /**
     * Find the best matching rate card.
     * Prioritizes Customer specific contracts over default zone-to-zone.
     */
    public function fetchApplicableRateCard(string $originZoneId, string $destZoneId, string $serviceTypeId, float $chargeableWeight, ?string $customerId = null): ?RateCard
    {
        $query = RateCard::query()
            ->where('origin_zone_id', $originZoneId)
            ->where('destination_zone_id', $destZoneId)
            ->where('service_type_id', $serviceTypeId)
            ->where('is_active', true)
            ->where(function ($q) {
                $now = now()->toDateString();
                $q->whereNull('effective_from')->orWhere('effective_from', '<=', $now);
            })
            ->where(function ($q) {
                $now = now()->toDateString();
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $now);
            })
            ->where('weight_slab_min', '<=', $chargeableWeight)
            ->where('weight_slab_max', '>=', $chargeableWeight);

        if ($customerId) {
            // Check for customer specific first
            $customerRate = (clone $query)->where('customer_id', $customerId)->first();
            if ($customerRate) {
                return $customerRate;
            }
        }

        // Fallback to default (null customer_id)
        return $query->whereNull('customer_id')->first();
    }

    /**
     * Calculate the full total charges and breakdown.
     */
    public function calculateTotalCharges(RateCard $rateCard, float $actualWeight, float $volumetricWeight, array $requestedSurcharges = [], float $codAmount = 0): array
    {
        $chargeableWeight = max($actualWeight, $volumetricWeight);
        
        // Base Freight calculation
        $baseFreight = (float) $rateCard->base_rate;
        
        if ($chargeableWeight > $rateCard->weight_slab_min) {
            $extraWeight = $chargeableWeight - $rateCard->weight_slab_min;
            // Assuming additional_weight_rate is per Kg or per slab (simplified to per Kg here)
            // Typically this needs to be rounded up to the nearest Kg or 500g based on business rules.
            // For now, we multiply by the exact float difference or round up.
            $billableExtraUnits = ceil($extraWeight); 
            $baseFreight += ($billableExtraUnits * (float) $rateCard->additional_weight_rate);
        }

        $surchargeBreakdown = [
            'base_freight' => $baseFreight,
            'fuel_surcharge' => 0.00,
            'cod_surcharge' => 0.00,
            'other_surcharges' => 0.00,
        ];

        // Apply surcharges
        foreach ($rateCard->surcharges as $surcharge) {
            // Skip COD if it wasn't requested or amount is 0
            if ($surcharge->type === 'COD' && (!in_array('COD', $requestedSurcharges) || $codAmount <= 0)) {
                continue;
            }

            $calculatedAmount = 0.00;

            if ($surcharge->value_type === 'FLAT') {
                $calculatedAmount = (float) $surcharge->value;
            } elseif ($surcharge->value_type === 'PERCENTAGE') {
                $basis = ($surcharge->type === 'COD') ? $codAmount : $baseFreight;
                $calculatedAmount = $basis * ((float) $surcharge->value / 100);
                
                // Enforce Min/Max
                if ($surcharge->min_charge && $calculatedAmount < $surcharge->min_charge) {
                    $calculatedAmount = (float) $surcharge->min_charge;
                }
                if ($surcharge->max_charge && $calculatedAmount > $surcharge->max_charge) {
                    $calculatedAmount = (float) $surcharge->max_charge;
                }
            }

            // Categorize in breakdown
            if ($surcharge->type === 'FUEL') {
                $surchargeBreakdown['fuel_surcharge'] += $calculatedAmount;
            } elseif ($surcharge->type === 'COD') {
                $surchargeBreakdown['cod_surcharge'] += $calculatedAmount;
            } else {
                $surchargeBreakdown['other_surcharges'] += $calculatedAmount;
            }
        }

        $totalCharges = array_sum($surchargeBreakdown);

        return [
            'chargeable_weight' => $chargeableWeight,
            'breakdown' => $surchargeBreakdown,
            'total_charges' => round($totalCharges, 2),
            'currency' => $this->getBaseCurrency(),
        ];
    }
}
