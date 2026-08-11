<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerLedgerResource\Pages;
use App\Filament\Resources\CustomerLedgerResource\RelationManagers;
use App\Models\CustomerLedger;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustomerLedgerResource extends Resource
{
    protected static ?string $model = CustomerLedger::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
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
                TextInput::make('reference_type')->disabled(),
                TextInput::make('reference_id')->disabled(),
                TextInput::make('debit')->disabled(),
                TextInput::make('credit')->disabled(),
                TextInput::make('balance_after')->disabled(),
                TextInput::make('remarks')->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('customer.name')->searchable(),
                TextColumn::make('reference_type'),
                TextColumn::make('reference_id'),
                TextColumn::make('debit'),
                TextColumn::make('credit'),
                TextColumn::make('balance_after'),
                TextColumn::make('created_at')->dateTime(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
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
            'index' => Pages\ListCustomerLedgers::route('/'),
            'create' => Pages\CreateCustomerLedger::route('/create'),
            'edit' => Pages\EditCustomerLedger::route('/{record}/edit'),
        ];
    }
}
