<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeliveryPodResource\Pages;
use App\Models\DeliveryPod;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DeliveryPodResource extends Resource
{
    protected static ?string $model = DeliveryPod::class;
    protected static ?string $navigationIcon = 'heroicon-o-check-badge';
    protected static ?string $navigationGroup = 'Operations';

    // Disabling Creation & Deletion
    public static function canCreate(): bool
    {
        return false;
    }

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
                    ->disabled(),
                Forms\Components\TextInput::make('receiver_name')
                    ->disabled(),
                Forms\Components\TextInput::make('receiver_signature_path')
                    ->disabled(),
                Forms\Components\TextInput::make('receiver_photo_path')
                    ->disabled(),
                Forms\Components\TextInput::make('pod_image_path')
                    ->disabled(),
                Forms\Components\Textarea::make('delivery_remarks')
                    ->disabled()
                    ->columnSpanFull(),
                Forms\Components\Select::make('delivered_by')
                    ->placeholder('Search driver...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'mobile'])
                    ->optionsLimit(20)
                    
                    ->placeholder('Search driver...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'mobile'])
                    ->optionsLimit(20)
                    
                    ->relationship('deliveredBy', 'name')
                    ->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('shipment.awb_number')->searchable(),
                Tables\Columns\TextColumn::make('receiver_name')->searchable(),
                Tables\Columns\TextColumn::make('deliveredBy.name')->label('Delivered By')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->label('Delivered At')->dateTime()->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('downloadPod')
                    ->label('Download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (DeliveryPod $record) => null), // Placeholder
                Tables\Actions\Action::make('printPod')
                    ->label('Print')
                    ->icon('heroicon-o-printer')
                    ->action(fn (DeliveryPod $record) => null)
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([]);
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
            'index' => Pages\ListDeliveryPods::route('/'),
            'view' => Pages\ViewDeliveryPod::route('/{record}'),
        ];
    }
}
