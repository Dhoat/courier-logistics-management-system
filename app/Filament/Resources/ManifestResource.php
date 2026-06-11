<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ManifestResource\Pages;
use App\Filament\Resources\ManifestResource\RelationManagers;
use App\Models\Manifest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ManifestResource extends Resource
{
    protected static ?string $model = Manifest::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-duplicate';
    protected static ?string $navigationGroup = 'Operations';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('manifest_number')
                    ->disabled()
                    ->dehydrated(false),
                Forms\Components\TextInput::make('source_type')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('source_id')
                    ->required()
                    ->maxLength(36),
                Forms\Components\TextInput::make('destination_type')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('destination_id')
                    ->required()
                    ->maxLength(36),
                Forms\Components\Select::make('status_id')
                    ->relationship('status', 'name')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('manifest_number')->searchable(),
                Tables\Columns\TextColumn::make('source_type')->searchable(),
                Tables\Columns\TextColumn::make('destination_type')->searchable(),
                Tables\Columns\TextColumn::make('status.name')->badge(),
                Tables\Columns\TextColumn::make('createdBy.name')->label('Created By')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('dispatchManifest')
                    ->label('Dispatch')
                    ->icon('heroicon-o-paper-airplane')
                    ->action(fn (Manifest $record) => app(\App\Services\ManifestService::class)->dispatchManifest($record->id))
                    ->requiresConfirmation(),
                Tables\Actions\Action::make('receiveManifest')
                    ->label('Receive')
                    ->icon('heroicon-o-inbox-arrow-down')
                    ->action(fn (Manifest $record) => app(\App\Services\ManifestService::class)->receiveManifest($record->id))
                    ->requiresConfirmation(),
                Tables\Actions\Action::make('printManifest')
                    ->label('Print')
                    ->icon('heroicon-o-printer')
                    ->action(fn (Manifest $record) => null)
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
            RelationManagers\ManifestShipmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListManifests::route('/'),
            'create' => Pages\CreateManifest::route('/create'),
            'view' => Pages\ViewManifest::route('/{record}'),
            'edit' => Pages\EditManifest::route('/{record}/edit'),
        ];
    }
}
