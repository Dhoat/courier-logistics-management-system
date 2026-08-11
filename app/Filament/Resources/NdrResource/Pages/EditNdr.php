<?php

namespace App\Filament\Resources\NdrResource\Pages;

use App\Filament\Resources\NdrResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditNdr extends EditRecord
{
    protected static string $resource = NdrResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
