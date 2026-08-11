<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CodSettlementResource\Pages;
use App\Filament\Resources\CodSettlementResource\RelationManagers;
use App\Models\CodSettlement;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use App\Services\CodSettlementService;
use Illuminate\Support\Facades\App;

class CodSettlementResource extends Resource
{
    protected static ?string $model = CodSettlement::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('settlement_number')->disabled(),
                Select::make('customer_id')
                    ->placeholder('Search customer by phone, name or email')
                    ->selectablePlaceholder(false)
                    ->searchable(['mobile', 'id', 'name', 'email'])
                    ->optionsLimit(20)
                    
                    ->placeholder('Search customer by phone, name or email')
                    ->selectablePlaceholder(false)
                    ->searchable(['mobile', 'id', 'name', 'email'])
                    ->optionsLimit(20)
                    
                    ->relationship('customer', 'name')
                    ->disabled(),
                TextInput::make('amount_collected')->disabled(),
                TextInput::make('amount_payable')->disabled(),
                TextInput::make('status')->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('settlement_number')->searchable(),
                TextColumn::make('customer.name')->searchable(),
                TextColumn::make('amount_collected'),
                TextColumn::make('amount_payable'),
                TextColumn::make('status')->badge(),
                TextColumn::make('settled_at')->dateTime(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Action::make('mark_settled')
                    ->icon('heroicon-o-check-circle')
                    ->action(function (CodSettlement $record) {
                        $service = App::make(CodSettlementService::class);
                        $service->markSettled($record);
                    })
                    ->visible(fn (CodSettlement $record) => $record->status === \App\Enums\CodSettlementStatus::PENDING->value),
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
            'index' => Pages\ListCodSettlements::route('/'),
            'create' => Pages\CreateCodSettlement::route('/create'),
            'edit' => Pages\EditCodSettlement::route('/{record}/edit'),
        ];
    }
}
