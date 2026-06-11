<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\AWBService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AWBServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'NumberSequenceSeeder']);
    }

    public function test_can_generate_valid_awb_format()
    {
        // Mocking the sequence retrieval
        $service = new AWBService();
        $awb = $service->generateAwbNumber();
        
        $this->assertStringStartsWith('AWB', $awb);
        $this->assertEquals(13, strlen($awb)); // AWB + 10 digits
    }
}
