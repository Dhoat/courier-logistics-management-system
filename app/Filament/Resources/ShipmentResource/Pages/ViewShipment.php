<?php
namespace App\Filament\Resources\ShipmentResource\Pages;
use App\Filament\Resources\ShipmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use App\Services\DeliveryService;

class ViewShipment extends ViewRecord
{
    protected static string $resource = ShipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('assignDriver')
                ->label('Assign Driver')
                ->icon('heroicon-o-truck')
                ->form([
                    \Filament\Forms\Components\Select::make('driver_id')
                        ->label('Select Delivery Staff')
                        ->options(\App\Models\User::role('Delivery Staff')->pluck('name', 'id'))
                        ->required()
                ])
                ->action(function (array $data, \App\Models\Shipment $record): void {
                    app(DeliveryService::class)->assignDeliveryStaff($record->id, $data['driver_id']);
                    \Filament\Notifications\Notification::make()
                        ->title('Driver Assigned Successfully')
                        ->success()
                        ->send();
                }),
        ];
    }
}
