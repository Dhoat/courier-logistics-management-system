<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\SystemSetting;

class RtoChargeEngine
{
    /**
     * Calculate the RTO charge using the fallback engine logic.
     * 1. Customer Specific RTO Rate
     * 2. Global RTO Rate
     * 3. Percentage of Forward Freight (System Setting)
     */
    public function calculate(Shipment $original): float
    {
        // For now, Customer Specific and Global Rates are mocked or return null.
        // We will default to the percentage fallback logic.

        $customerSpecificRate = $this->getCustomerSpecificRate($original->sender_id);
        if ($customerSpecificRate !== null) {
            return $customerSpecificRate;
        }

        $globalRate = $this->getGlobalRate();
        if ($globalRate !== null) {
            return $globalRate;
        }

        return $this->calculatePercentageFallback($original);
    }

    protected function getCustomerSpecificRate(string $customerId): ?float
    {
        // Future implementation: Fetch from Customer RTO rate matrix
        return null;
    }

    protected function getGlobalRate(): ?float
    {
        // Future implementation: Fetch from Global RTO rate matrix
        return null;
    }

    protected function calculatePercentageFallback(Shipment $original): float
    {
        $setting = SystemSetting::where('setting_key', 'rto_charge_fallback_percentage')->first();
        $percentage = $setting ? (float) $setting->setting_value : 100.0;

        $forwardFreight = (float) $original->total_charges;
        
        return round($forwardFreight * ($percentage / 100), 2);
    }
}
