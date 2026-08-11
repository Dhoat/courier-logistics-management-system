<?php

namespace App\Filament\Resources\CodSettlementResource\Pages;

use App\Filament\Resources\CodSettlementResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCodSettlements extends ListRecords
{
    protected static string $resource = CodSettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
