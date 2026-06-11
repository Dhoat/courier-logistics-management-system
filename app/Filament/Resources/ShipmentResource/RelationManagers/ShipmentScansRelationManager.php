<?php
namespace App\Filament\Resources\ShipmentResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ShipmentScansRelationManager extends RelationManager
{
    protected static string $relationship = 'scans';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('scan_type')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('location_type')
                    ->maxLength(255),
                Forms\Components\TextInput::make('location_id')
                    ->maxLength(36),
                Forms\Components\Textarea::make('remarks')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('scan_type')->searchable(),
                Tables\Columns\TextColumn::make('scannedBy.name')->label('Scanned By'),
                Tables\Columns\TextColumn::make('location_type')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->label('Timestamp')->dateTime()->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['scanned_by'] = auth()->id();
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
