<?php

namespace App\Filament\Resources\DeliveryRunSheetResource\Pages;

use App\Filament\Resources\DeliveryRunSheetResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDeliveryRunSheets extends ListRecords
{
    protected static string $resource = DeliveryRunSheetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
