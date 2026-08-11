<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\ScanService;

class ScanServiceTest extends TestCase
{
    protected ScanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ScanService();
    }

    public function test_can_scan_shipment_with_raw_barcode()
    {
        $result = $this->service->scanShipment('AWB-12345', 'DEVICE-1', 'HUB-A');
        
        $this->assertEquals('success', $result['status']);
        $this->assertEquals('shipment', $result['entity']);
        $this->assertEquals('AWB-12345', $result['tracking_number']);
    }

    public function test_can_scan_shipment_with_structured_qr()
    {
        $payload = json_encode(['t' => 'awb', 'id' => 'AWB-JSON-999', 'cod' => 150]);
        $result = $this->service->scanShipment($payload, 'DEVICE-1', 'HUB-A');
        
        $this->assertEquals('success', $result['status']);
        $this->assertEquals('AWB-JSON-999', $result['tracking_number']);
    }

    public function test_can_scan_manifest()
    {
        $result = $this->service->scanManifest('MNF-123', 'DEVICE-1', 'HUB-A');
        
        $this->assertEquals('manifest', $result['entity']);
        $this->assertEquals('MNF-123', $result['manifest_number']);
    }

    public function test_can_scan_bag()
    {
        $result = $this->service->scanBag('BAG-123', 'DEVICE-1', 'BRANCH-A');
        
        $this->assertEquals('bag', $result['entity']);
        $this->assertEquals('BAG-123', $result['bag_number']);
    }
}
