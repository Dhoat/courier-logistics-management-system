<?php
namespace App\Filament\Resources\ManifestResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use App\Services\ManifestService;

class ManifestShipmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'manifestShipments';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('shipment_id')
                    ->relationship('shipment', 'awb_number')
                    ->required()
                    ->searchable(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('shipment.awb_number')->searchable(),
                Tables\Columns\TextColumn::make('shipment.status.name')->badge(),
                Tables\Columns\TextColumn::make('created_at')->dateTime(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Add Shipment')
                    ->using(function (array $data, string $model): \Illuminate\Database\Eloquent\Model {
                        // Use ManifestService to add shipment to manifest
                        $service = app(ManifestService::class);
                        $service->addShipmentsToManifest($this->getOwnerRecord()->id, [$data['shipment_id']]);
                        return $this->getOwnerRecord()->manifestShipments()->where('shipment_id', $data['shipment_id'])->first();
                    }),
            ])
            ->actions([
                Tables\Actions\DeleteAction::make()
                    ->label('Remove')
                    ->using(function (\Illuminate\Database\Eloquent\Model $record) {
                        $service = app(ManifestService::class);
                        $service->removeShipmentsFromManifest($this->getOwnerRecord()->id, [$record->shipment_id]);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('Remove Selected')
                        ->using(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $service = app(ManifestService::class);
                            $shipmentIds = $records->pluck('shipment_id')->toArray();
                            $service->removeShipmentsFromManifest($this->getOwnerRecord()->id, $shipmentIds);
                        }),
                ]),
            ]);
    }
}
