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
        // Add created_by manually
        $data['created_by'] = auth()->id();

        // Intercept standard create and route to ManifestService
        $service = app(\App\Services\ManifestService::class);
        return $service->createManifest($data);
    }
}
