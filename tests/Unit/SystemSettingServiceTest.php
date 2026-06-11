<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\SystemSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SystemSettingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_get_and_set_settings()
    {
        $service = app(SystemSettingService::class);
        
        $service->updateSetting('tax_rate', '18.00');
        $value = $service->getSetting('tax_rate');
        
        $this->assertEquals('18.00', $value);
    }
}
