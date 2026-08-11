<?php

namespace App\Filament\Resources\DeliveryRunSheetResource\RelationManagers;

use App\Models\Shipment;
use App\Services\DrsService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShipmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'shipments';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('awb_number')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('awb_number')
            ->columns([
                Tables\Columns\TextColumn::make('sequence_number')
                    ->label('Seq')
                    ->sortable(),
                Tables\Columns\TextColumn::make('awb_number'),
                Tables\Columns\TextColumn::make('receiver_name'),
                Tables\Columns\TextColumn::make('status.name')
                    ->label('Current Status')
                    ->badge(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\Action::make('attachShipment')
                    ->label('Add Shipment')
                    ->icon('heroicon-o-plus')
                    ->form([
                        Forms\Components\Select::make('shipment_id')
                    ->placeholder('Search shipment (AWB)...')
                    ->selectablePlaceholder(false)
                    ->searchable(['awb_number'])
                    ->optionsLimit(20)
                    
                    ->placeholder('Search shipment (AWB)...')
                    ->selectablePlaceholder(false)
                    ->searchable(['awb_number'])
                    ->optionsLimit(20)
                    
                            ->label('Shipment')
                            ->options(function () {
                                $query = Shipment::with('status');
                                $user = auth()->user();
                                if ($user->hasRole('Branch Manager')) {
                                    $query->where(function ($q) use ($user) {
                                        $q->where('origin_branch_id', $user->branch_id)
                                          ->orWhere('destination_branch_id', $user->branch_id);
                                    });
                                } elseif ($user->hasRole('Hub Manager')) {
                                    $query->whereRaw('1 = 0');
                                }
                                return $query->limit(100)
                                    ->get()
                                    ->mapWithKeys(fn($s) => [$s->id => $s->awb_number . ' - ' . ($s->status->name ?? 'Unknown')]);
                            })
                            ->searchable()
                            ->required(),
                        Forms\Components\TextInput::make('sequence_number')
                            ->numeric()
                            ->default(0)
                            ->required(),
                    ])
                    ->action(function (array $data, RelationManager $livewire) {
                        try {
                            app(DrsService::class)->assignShipments(
                                $livewire->ownerRecord, 
                                [
                                    [
                                        'shipment_id' => $data['shipment_id'],
                                        'sequence_number' => $data['sequence_number']
                                    ]
                                ]
                            );
                            \Filament\Notifications\Notification::make()
                                ->title('Shipment Assigned')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            \Filament\Notifications\Notification::make()
                                ->title('Assignment Failed')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->visible(fn(RelationManager $livewire) => $livewire->ownerRecord->status === 'draft'),
            ])
            ->actions([
                Tables\Actions\DetachAction::make()
                    ->visible(fn(RelationManager $livewire) => $livewire->ownerRecord->status === 'draft'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DetachBulkAction::make()
                        ->visible(fn(RelationManager $livewire) => $livewire->ownerRecord->status === 'draft'),
                ]),
            ])
            ->defaultSort('sequence_number', 'asc');
    }
}
