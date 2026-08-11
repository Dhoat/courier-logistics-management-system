<?php

namespace App\Filament\Resources\LkpNdrReasonResource\Pages;

use App\Filament\Resources\LkpNdrReasonResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLkpNdrReason extends EditRecord
{
    protected static string $resource = LkpNdrReasonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
