<?php
namespace App\Filament\Resources\BagResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use App\Services\BagService;

class BagShipmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'bagShipments';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('shipment_id')
                    ->placeholder('Search shipment (AWB)...')
                    ->selectablePlaceholder(false)
                    ->searchable(['awb_number'])
                    ->optionsLimit(20)
                    
                    ->placeholder('Search shipment (AWB)...')
                    ->selectablePlaceholder(false)
                    ->searchable(['awb_number'])
                    ->optionsLimit(20)
                    
                    ->relationship('shipment', 'awb_number', function ($query) {
                        $query->whereHas('status', fn($q) => $q->where('code', 'MANIFESTED'))
                              ->whereDoesntHave('bagShipments');
                        $user = auth()->user();
                        if ($user->hasRole('Branch Manager')) {
                            $query->where(function ($q) use ($user) {
                                $q->where('origin_branch_id', $user->branch_id)
                                  ->orWhere('destination_branch_id', $user->branch_id);
                            });
                        } elseif ($user->hasRole('Hub Manager')) {
                            $query->where(function ($q) use ($user) {
                                $q->where('origin_hub_id', $user->hub_id)
                                  ->orWhere('destination_hub_id', $user->hub_id);
                            });
                        }
                    })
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
                    ->visible(fn () => $this->getOwnerRecord()->status && $this->getOwnerRecord()->status->code === 'OPEN')
                    ->using(function (array $data, string $model): \Illuminate\Database\Eloquent\Model {
                        $service = app(BagService::class);
                        $service->addShipmentsToBag($this->getOwnerRecord()->id, [$data['shipment_id']]);
                        return $this->getOwnerRecord()->bagShipments()->where('shipment_id', $data['shipment_id'])->first();
                    }),
            ])
            ->actions([
                Tables\Actions\DeleteAction::make()
                    ->label('Remove')
                    ->visible(fn () => $this->getOwnerRecord()->status && $this->getOwnerRecord()->status->code === 'OPEN')
                    ->using(function (\Illuminate\Database\Eloquent\Model $record) {
                        $service = app(BagService::class);
                        $service->removeShipmentsFromBag($this->getOwnerRecord()->id, [$record->shipment_id]);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('Remove Selected')
                        ->visible(fn () => $this->getOwnerRecord()->status && $this->getOwnerRecord()->status->code === 'OPEN')
                        ->using(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $service = app(BagService::class);
                            $shipmentIds = $records->pluck('shipment_id')->toArray();
                            $service->removeShipmentsFromBag($this->getOwnerRecord()->id, $shipmentIds);
                        }),
                ]),
            ]);
    }
}
