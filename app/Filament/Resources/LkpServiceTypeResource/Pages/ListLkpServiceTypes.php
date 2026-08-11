<?php

namespace App\Filament\Resources\LkpServiceTypeResource\Pages;

use App\Filament\Resources\LkpServiceTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLkpServiceTypes extends ListRecords
{
    protected static string $resource = LkpServiceTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
