<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShipmentScanResource\Pages;
use App\Models\ShipmentScan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ShipmentScanResource extends Resource
{
    protected static ?string $model = ShipmentScan::class;
    protected static ?string $navigationIcon = 'heroicon-o-qr-code';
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
                Forms\Components\TextInput::make('scan_type')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('scanned_by')
                    ->relationship('scannedBy', 'name')
                    ->searchable(),
                Forms\Components\TextInput::make('location_type')
                    ->maxLength(255),
                Forms\Components\TextInput::make('location_id')
                    ->maxLength(36),
                Forms\Components\Textarea::make('remarks')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('scan_type')->searchable(),
                Tables\Columns\TextColumn::make('shipment.awb_number')->searchable(),
                Tables\Columns\TextColumn::make('scannedBy.name')->label('Scanned By')->searchable(),
                Tables\Columns\TextColumn::make('location_type')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->label('Timestamp')->dateTime()->sortable(),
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
            'index' => Pages\ListShipmentScans::route('/'),
            'create' => Pages\CreateShipmentScan::route('/create'),
            'edit' => Pages\EditShipmentScan::route('/{record}/edit'),
        ];
    }
}
