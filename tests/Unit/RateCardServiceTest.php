<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\SystemSetting;
use App\Models\RateCard;
use App\Models\RateCardSurcharge;
use App\Models\LkpServiceType;
use App\Models\Zone;
use App\Services\RateCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RateCardServiceTest extends TestCase
{
    use RefreshDatabase;

    protected RateCardService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(RateCardService::class);
    }

    public function test_volumetric_weight_respects_system_divisor()
    {
        SystemSetting::create(['setting_key' => 'volumetric_divisor', 'setting_value' => '6000']);
        
        // 60 x 50 x 50 = 150000 / 6000 = 25
        $weight = $this->service->calculateVolumetricWeight(60, 50, 50);
        $this->assertEquals(25.0, $weight);
    }

    public function test_default_volumetric_divisor_is_5000()
    {
        // 60 x 50 x 50 = 150000 / 5000 = 30
        $weight = $this->service->calculateVolumetricWeight(60, 50, 50);
        $this->assertEquals(30.0, $weight);
    }

    public function test_cod_surcharge_respects_min_and_max_limits()
    {
        $serviceType = LkpServiceType::create(['code' => 'EXP', 'name' => 'Express']);
        $zoneA = Zone::create(['code' => 'ZA', 'name' => 'Zone A']);
        $zoneB = Zone::create(['code' => 'ZB', 'name' => 'Zone B']);

        $rateCard = RateCard::create([
            'service_type_id' => $serviceType->id,
            'origin_zone_id' => $zoneA->id,
            'destination_zone_id' => $zoneB->id,
            'weight_slab_min' => 0,
            'weight_slab_max' => 5,
            'base_rate' => 100,
            'additional_weight_rate' => 50,
            'is_active' => true,
        ]);

        RateCardSurcharge::create([
            'rate_card_id' => $rateCard->id,
            'type' => 'COD',
            'value_type' => 'PERCENTAGE',
            'value' => 2.0, // 2%
            'min_charge' => 50.0,
            'max_charge' => 200.0,
        ]);

        // Test Minimum Boundary (2% of 1000 is 20, but min is 50)
        $chargesMin = $this->service->calculateTotalCharges($rateCard, 1.0, 1.0, ['COD'], 1000);
        $this->assertEquals(50.0, $chargesMin['breakdown']['cod_surcharge']);

        // Test Normal Calculation (2% of 5000 is 100, which is between 50 and 200)
        $chargesNormal = $this->service->calculateTotalCharges($rateCard, 1.0, 1.0, ['COD'], 5000);
        $this->assertEquals(100.0, $chargesNormal['breakdown']['cod_surcharge']);

        // Test Maximum Boundary (2% of 20000 is 400, but max is 200)
        $chargesMax = $this->service->calculateTotalCharges($rateCard, 1.0, 1.0, ['COD'], 20000);
        $this->assertEquals(200.0, $chargesMax['breakdown']['cod_surcharge']);
    }

    public function test_chargeable_weight_selects_highest_value()
    {
        $serviceType = LkpServiceType::create(['code' => 'EXP', 'name' => 'Express']);
        $zoneA = Zone::create(['code' => 'ZA', 'name' => 'Zone A']);
        $zoneB = Zone::create(['code' => 'ZB', 'name' => 'Zone B']);

        $rateCard = RateCard::create([
            'service_type_id' => $serviceType->id,
            'origin_zone_id' => $zoneA->id,
            'destination_zone_id' => $zoneB->id,
            'weight_slab_min' => 0,
            'weight_slab_max' => 10,
            'base_rate' => 100,
            'additional_weight_rate' => 10, // Per extra kg above base
            'is_active' => true,
        ]);

        // Volumetric is 10kg, Actual is 2kg
        $chargesVolumetric = $this->service->calculateTotalCharges($rateCard, 2.0, 10.0, []);
        $this->assertEquals(10.0, $chargesVolumetric['chargeable_weight']);
        // Base 100 + (10 - 0) * 10 = 200
        $this->assertEquals(200.0, $chargesVolumetric['breakdown']['base_freight']);

        // Actual is 15kg, Volumetric is 5kg
        $chargesActual = $this->service->calculateTotalCharges($rateCard, 15.0, 5.0, []);
        $this->assertEquals(15.0, $chargesActual['chargeable_weight']);
        // Base 100 + (15 - 0) * 10 = 250
        $this->assertEquals(250.0, $chargesActual['breakdown']['base_freight']);
    }
}
