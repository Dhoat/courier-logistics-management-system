<?php
namespace App\Filament\Resources\ShipmentScanResource\Pages;
use App\Filament\Resources\ShipmentScanResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListShipmentScans extends ListRecords
{
    protected static string $resource = ShipmentScanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
