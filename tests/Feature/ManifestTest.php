<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Manifest;
use App\Models\Shipment;
use App\Services\ManifestService;
use App\Models\LkpStatus;

class ManifestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'StatusSeeder']);
    }

    public function test_can_add_shipments_to_manifest_and_prevent_duplicates()
    {
        $draftStatus = LkpStatus::where('code', 'DRAFT')->where('type', 'MANIFEST_STATUS')->first();
        $bookedStatus = LkpStatus::where('code', 'BOOKED')->where('type', 'SHIPMENT_STATUS')->first();
        
        $manifest = Manifest::factory()->create([
            'status_id' => $draftStatus->id
        ]);
        $shipment = Shipment::factory()->create([
            'status_id' => $bookedStatus->id
        ]);

        $service = app(ManifestService::class);
        
        // Add first time (signature changed, no longer takes status_id)
        $service->addShipmentsToManifest($manifest->id, [$shipment->id]);
        
        $this->assertDatabaseHas('manifest_shipments', [
            'manifest_id' => $manifest->id,
            'shipment_id' => $shipment->id,
        ]);

        // Attempt duplicate addition
        $this->expectException(\Exception::class);
        $service->addShipmentsToManifest($manifest->id, [$shipment->id]);
    }
}
