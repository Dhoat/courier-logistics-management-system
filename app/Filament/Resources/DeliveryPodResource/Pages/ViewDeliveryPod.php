<?php
namespace App\Filament\Resources\DeliveryPodResource\Pages;
use App\Filament\Resources\DeliveryPodResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewDeliveryPod extends ViewRecord
{
    protected static string $resource = DeliveryPodResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
