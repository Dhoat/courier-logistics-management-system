<?php
namespace App\Filament\Resources\BagResource\Pages;
use App\Filament\Resources\BagResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBag extends CreateRecord
{
    protected static string $resource = BagResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // Intercept standard create and route to BagService
        $service = app(\App\Services\BagService::class);
        return $service->createBag($data['source_hub_id'], $data['destination_hub_id']);
    }
}
