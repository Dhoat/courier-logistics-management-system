<?php

namespace App\Filament\Resources\DeliveryRunSheetResource\Pages;

use App\Filament\Resources\DeliveryRunSheetResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewDeliveryRunSheet extends ViewRecord
{
    protected static string $resource = DeliveryRunSheetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
