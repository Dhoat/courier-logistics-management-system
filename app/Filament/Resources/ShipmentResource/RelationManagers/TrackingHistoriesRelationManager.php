<?php
namespace App\Filament\Resources\ShipmentResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class TrackingHistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'trackingHistories';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('status_id')
                    ->placeholder('Select status...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name'])
                    ->optionsLimit(20)
                    ->preload()
                    ->placeholder('Select status...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name'])
                    ->optionsLimit(20)
                    ->preload()
                    ->relationship('status', 'name', fn ($query) => $query->where('type', 'SHIPMENT_STATUS'))
                    ->required()
                    ->searchable(),
                Forms\Components\TextInput::make('location')
                    ->maxLength(255),
                Forms\Components\Textarea::make('remarks')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('status.name')->badge(),
                Tables\Columns\TextColumn::make('location')->searchable(),
                Tables\Columns\TextColumn::make('remarks')->limit(50),
                Tables\Columns\TextColumn::make('updatedBy.name')->label('Updated By'),
                Tables\Columns\TextColumn::make('created_at')->label('Timestamp')->dateTime()->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['updated_by'] = auth()->id();
                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
