<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InvoiceResource\Pages;
use App\Filament\Resources\InvoiceResource\RelationManagers;
use App\Models\Invoice;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-currency-rupee';
    protected static ?string $navigationGroup = 'Billing';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('invoice_number')
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Auto-generated upon creation.'),
                Forms\Components\Select::make('customer_id')
                    ->placeholder('Search customer by phone, name or email')
                    ->selectablePlaceholder(false)
                    ->searchable(['mobile', 'id', 'name', 'email'])
                    ->optionsLimit(20)
                    
                    ->placeholder('Search customer by phone, name or email')
                    ->selectablePlaceholder(false)
                    ->searchable(['mobile', 'id', 'name', 'email'])
                    ->optionsLimit(20)
                    
                    ->relationship('customer', 'name')
                    ->required()
                    ->searchable(),
                Forms\Components\TextInput::make('total_amount')
                    ->disabled()
                    ->dehydrated(false)
                    ->numeric(),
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
                    ->relationship('status', 'name', fn ($query) => $query->where('type', 'FINANCE_STATUS'))
                    ->required(),
                Forms\Components\DatePicker::make('issue_date')
                    ->required(),
                Forms\Components\DatePicker::make('due_date')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')->searchable(),
                Tables\Columns\TextColumn::make('customer.name')->searchable(),
                Tables\Columns\TextColumn::make('total_amount')->money('INR'),
                Tables\Columns\TextColumn::make('status.name')->badge(),
                Tables\Columns\TextColumn::make('issue_date')->date()->sortable(),
                Tables\Columns\TextColumn::make('due_date')->date()->sortable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('downloadPdf')
                    ->label('Download PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (Invoice $record) => null), // Placeholder
                Tables\Actions\Action::make('printInvoice')
                    ->label('Print')
                    ->icon('heroicon-o-printer')
                    ->action(fn (Invoice $record) => null)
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
            RelationManagers\InvoiceItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'view' => Pages\ViewInvoice::route('/{record}'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}
