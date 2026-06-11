<?php
namespace App\Filament\Resources\ShipmentResource\Pages;
use App\Filament\Resources\ShipmentResource;
use Filament\Resources\Pages\CreateRecord;
use App\Services\ShipmentService;
use Illuminate\Database\Eloquent\Model;

class CreateShipment extends CreateRecord
{
    protected static string $resource = ShipmentResource::class;

    /**
     * Override creation to use the ShipmentService.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $service = app(ShipmentService::class);
        $creatorId = auth()->id();
        $statusId = $data['status_id'];
        
        return $service->createShipment($data, $statusId, $creatorId);
    }
}
