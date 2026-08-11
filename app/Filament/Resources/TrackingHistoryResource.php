<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TrackingHistoryResource\Pages;
use App\Models\TrackingHistory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TrackingHistoryResource extends Resource
{
    protected static ?string $model = TrackingHistory::class;
    protected static ?string $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationGroup = 'Operations';

    public static function form(Form $form): Form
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
                    
                    ->relationship('shipment', 'awb_number')
                    ->required()
                    ->searchable(),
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
                Forms\Components\Select::make('updated_by')
                    ->relationship('updatedBy', 'name')
                    ->searchable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('shipment.awb_number')->searchable(),
                Tables\Columns\TextColumn::make('status.name')->badge(),
                Tables\Columns\TextColumn::make('location')->searchable(),
                Tables\Columns\TextColumn::make('remarks')->limit(50),
                Tables\Columns\TextColumn::make('updatedBy.name')->label('Updated By')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrackingHistories::route('/'),
            'create' => Pages\CreateTrackingHistory::route('/create'),
            'edit' => Pages\EditTrackingHistory::route('/{record}/edit'),
        ];
    }
}
