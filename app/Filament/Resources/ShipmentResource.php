<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShipmentResource\Pages;
use App\Filament\Resources\ShipmentResource\RelationManagers;
use App\Models\Shipment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ShipmentResource extends Resource
{
    protected static ?string $model = Shipment::class;
    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationGroup = 'Operations';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('awb_number')
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Auto-generated upon creation.'),
                Forms\Components\Select::make('sender_id')
                    ->relationship('sender', 'name')
                    ->searchable()
                    ->required(),
                Forms\Components\TextInput::make('receiver_name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('receiver_phone')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Textarea::make('receiver_address')
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\Select::make('origin_branch_id')
                    ->relationship('originBranch', 'name')
                    ->searchable()
                    ->required(),
                Forms\Components\Select::make('destination_branch_id')
                    ->relationship('destinationBranch', 'name')
                    ->searchable()
                    ->required(),
                Forms\Components\Select::make('status_id')
                    ->relationship('status', 'name')
                    ->required(),
                Forms\Components\TextInput::make('weight')
                    ->numeric()
                    ->required(),
                Forms\Components\TextInput::make('charges')
                    ->numeric()
                    ->required(),
                Forms\Components\Select::make('assigned_driver_id')
                    ->relationship('assignedDriver', 'name')
                    ->searchable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('awb_number')->searchable(),
                Tables\Columns\TextColumn::make('sender.name')->searchable(),
                Tables\Columns\TextColumn::make('receiver_name')->searchable(),
                Tables\Columns\TextColumn::make('originBranch.name')->label('Origin')->searchable(),
                Tables\Columns\TextColumn::make('destinationBranch.name')->label('Destination')->searchable(),
                Tables\Columns\TextColumn::make('status.name')->badge(),
                Tables\Columns\TextColumn::make('weight'),
                Tables\Columns\TextColumn::make('charges')->money('INR'),
                Tables\Columns\TextColumn::make('assignedDriver.name')->label('Driver')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('printLabel')
                    ->label('Print Label')
                    ->icon('heroicon-o-printer')
                    ->action(fn (Shipment $record) => null) // Placeholder for PDF generation
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('generateTrackingLink')
                    ->label('Tracking Link')
                    ->icon('heroicon-o-link')
                    ->action(fn (Shipment $record) => null), // Placeholder
                Tables\Actions\RestoreAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TrackingHistoriesRelationManager::class,
            RelationManagers\ShipmentScansRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShipments::route('/'),
            'create' => Pages\CreateShipment::route('/create'),
            'view' => Pages\ViewShipment::route('/{record}'),
            'edit' => Pages\EditShipment::route('/{record}/edit'),
        ];
    }
    
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
