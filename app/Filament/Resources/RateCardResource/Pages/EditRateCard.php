<?php

namespace App\Filament\Resources\RateCardResource\Pages;

use App\Filament\Resources\RateCardResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRateCard extends EditRecord
{
    protected static string $resource = RateCardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('activities')
                ->url(fn ($record) => RateCardResource::getUrl('activities', ['record' => $record]))
                ->icon('heroicon-m-clock'),
            Actions\DeleteAction::make(),
        ];
    }
}
