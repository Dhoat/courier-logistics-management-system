<?php

namespace App\Filament\Resources\CodSettlementResource\Pages;

use App\Filament\Resources\CodSettlementResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCodSettlement extends EditRecord
{
    protected static string $resource = CodSettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
