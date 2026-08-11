<?php

namespace App\Filament\Resources\NdrResource\Pages;

use App\Filament\Resources\NdrResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListNdrs extends ListRecords
{
    protected static string $resource = NdrResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
