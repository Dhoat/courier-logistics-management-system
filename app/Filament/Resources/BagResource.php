<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BagResource\Pages;
use App\Filament\Resources\BagResource\RelationManagers;
use App\Models\Bag;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BagResource extends Resource
{
    protected static ?string $model = Bag::class;
    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationGroup = 'Operations';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('bag_number')
                    ->disabled()
                    ->dehydrated(false),
                Forms\Components\TextInput::make('seal_number')
                    ->maxLength(255),
                Forms\Components\TextInput::make('weight')
                    ->numeric(),
                Forms\Components\Select::make('source_hub_id')
                    ->relationship('sourceHub', 'name')
                    ->required()
                    ->searchable(),
                Forms\Components\Select::make('destination_hub_id')
                    ->relationship('destinationHub', 'name')
                    ->required()
                    ->searchable(),
                Forms\Components\Select::make('status_id')
                    ->relationship('status', 'name')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('bag_number')->searchable(),
                Tables\Columns\TextColumn::make('seal_number')->searchable(),
                Tables\Columns\TextColumn::make('weight'),
                Tables\Columns\TextColumn::make('sourceHub.name')->searchable(),
                Tables\Columns\TextColumn::make('destinationHub.name')->searchable(),
                Tables\Columns\TextColumn::make('status.name')->badge(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('sealBag')
                    ->label('Seal')
                    ->icon('heroicon-o-lock-closed')
                    ->form([
                        Forms\Components\TextInput::make('seal_number')->required()
                    ])
                    ->action(fn (array $data, Bag $record) => app(\App\Services\BagService::class)->sealBag($record->id, $data['seal_number'])),
                Tables\Actions\Action::make('dispatchBag')
                    ->label('Dispatch')
                    ->icon('heroicon-o-paper-airplane')
                    ->action(fn (Bag $record) => app(\App\Services\BagService::class)->dispatchBag($record->id))
                    ->requiresConfirmation(),
                Tables\Actions\Action::make('receiveBag')
                    ->label('Receive')
                    ->icon('heroicon-o-inbox-arrow-down')
                    ->action(fn (Bag $record) => app(\App\Services\BagService::class)->receiveBag($record->id))
                    ->requiresConfirmation(),
                Tables\Actions\Action::make('printBagLabel')
                    ->label('Print Label')
                    ->icon('heroicon-o-printer')
                    ->action(fn (Bag $record) => null)
                    ->openUrlInNewTab(),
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
            RelationManagers\BagShipmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBags::route('/'),
            'create' => Pages\CreateBag::route('/create'),
            'view' => Pages\ViewBag::route('/{record}'),
            'edit' => Pages\EditBag::route('/{record}/edit'),
        ];
    }
}
