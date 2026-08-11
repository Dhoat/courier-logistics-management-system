<?php

namespace App\Filament\Resources\DeliveryRunSheetResource\Pages;

use App\Filament\Resources\DeliveryRunSheetResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDeliveryRunSheet extends EditRecord
{
    protected static string $resource = DeliveryRunSheetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
