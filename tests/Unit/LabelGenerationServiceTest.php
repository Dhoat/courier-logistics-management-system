<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Shipment;
use App\Models\Manifest;
use App\Models\Bag;
use App\Services\LabelGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LabelGenerationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected LabelGenerationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(LabelGenerationService::class);
    }

    public function test_can_generate_awb_label_pdf()
    {
        $shipment = Shipment::factory()->create(['awb_number' => 'AWB-TEST-001']);
        
        $pdf = $this->service->generateLabel($shipment);
        
        $this->assertNotNull($pdf);
        $this->assertNotEmpty($pdf->output());
    }

    public function test_can_generate_manifest_label_pdf()
    {
        $manifest = Manifest::factory()->create(['manifest_number' => 'MNF-TEST-001']);
        
        $pdf = $this->service->generateLabel($manifest);
        
        $this->assertNotNull($pdf);
        $this->assertNotEmpty($pdf->output());
    }

    public function test_can_generate_bag_label_pdf()
    {
        $bag = Bag::factory()->create(['bag_number' => 'BAG-TEST-001']);
        
        $pdf = $this->service->generateLabel($bag);
        
        $this->assertNotNull($pdf);
        $this->assertNotEmpty($pdf->output());
    }

    public function test_can_generate_bulk_labels()
    {
        $shipments = Shipment::factory()->count(3)->create();
        
        $pdf = $this->service->generateBulkLabels($shipments);
        
        $this->assertNotNull($pdf);
        $this->assertNotEmpty($pdf->output());
    }
}
