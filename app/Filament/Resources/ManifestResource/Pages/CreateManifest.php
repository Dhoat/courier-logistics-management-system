<?php
namespace App\Filament\Resources\ManifestResource\Pages;
use App\Filament\Resources\ManifestResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateManifest extends CreateRecord
{
    protected static string $resource = ManifestResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // Intercept standard create and route to ManifestService
        $service = app(\App\Services\ManifestService::class);
        return $service->createManifest($data['source_type'], $data['source_id'], $data['destination_type'], $data['destination_id'], auth()->id());
    }
}
