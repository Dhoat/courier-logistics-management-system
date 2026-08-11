<?php

namespace App\Filament\Resources;

use App\Enums\NdrAction;
use App\Enums\NdrStatus;
use App\Filament\Resources\NdrResource\Pages;
use App\Models\Ndr;
use App\Services\NdrService;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NdrResource extends Resource
{
    protected static ?string $model = Ndr::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-circle';
    protected static ?string $navigationGroup = 'Operations';
    protected static ?string $modelLabel = 'Non-Delivery Report';
    protected static ?string $pluralModelLabel = 'Non-Delivery Reports';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user->hasRole(['Admin', 'Operations Manager', 'Customer Support'])) {
            return $query;
        }

        if ($user->hasRole('Delivery Staff')) {
            return $query->where('driver_id', $user->id);
        }

        if ($user->hasRole('Branch Manager')) {
            return $query->whereHas('shipment', function ($q) use ($user) {
                $q->where('origin_branch_id', $user->branch_id)
                  ->orWhere('destination_branch_id', $user->branch_id);
            });
        }

        if ($user->hasRole('Hub Manager')) {
            return $query->whereHas('shipment', function ($q) use ($user) {
                $q->where('origin_hub_id', $user->hub_id)
                  ->orWhere('destination_hub_id', $user->hub_id);
            });
        }

        return $query->where('id', null); // Fallback: deny all
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('shipment.awb_number')
                    ->label('AWB Number')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('driver.name')
                    ->label('Driver')
                    ->searchable(),
                Tables\Columns\TextColumn::make('shipment.delivery_attempts')
                    ->label('Attempts')
                    ->sortable(),
                Tables\Columns\TextColumn::make('reason_name_snapshot')
                    ->label('Reason')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (NdrStatus $state): string => match ($state) {
                        NdrStatus::OPEN => 'warning',
                        NdrStatus::PENDING_CUSTOMER_RESPONSE => 'info',
                        NdrStatus::RESOLVED => 'success',
                        NdrStatus::CONVERTED_TO_RTO => 'danger',
                    }),
                Tables\Columns\IconColumn::make('override_attempt_limit')
                    ->label('Override Applied')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(NdrStatus::class),
                Tables\Filters\TernaryFilter::make('override_attempt_limit')
                    ->label('Override Applied'),
            ])
            ->actions([
                Tables\Actions\Action::make('resolve')
                    ->label('Resolve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Ndr $record): bool => 
                        auth()->user()->can('update', $record) && 
                        in_array($record->status, [NdrStatus::OPEN, NdrStatus::PENDING_CUSTOMER_RESPONSE])
                    )
                    ->form([
                        Forms\Components\Select::make('action_taken')
                            ->label('Action to Take')
                            ->options(NdrAction::class)
                            ->required()
                            ->reactive(),
                        
                        Forms\Components\Textarea::make('receiver_address')
                            ->label('Corrected Address')
                            ->visible(fn (Forms\Get $get) => $get('action_taken') === NdrAction::ADDRESS_CORRECTION->value)
                            ->required(fn (Forms\Get $get) => $get('action_taken') === NdrAction::ADDRESS_CORRECTION->value),

                        Forms\Components\Textarea::make('override_reason')
                            ->label('Override Reason')
                            ->helperText('This shipment has reached or exceeded the maximum delivery attempts. You must provide an override reason to schedule a reattempt.')
                            ->visible(fn (Forms\Get $get, Ndr $record) => 
                                $get('action_taken') === NdrAction::REATTEMPT->value && 
                                $record->shipment->delivery_attempts >= (int) app(\App\Services\SystemSettingService::class)->getSetting('max_delivery_attempts', 3)
                            )
                            ->required(fn (Forms\Get $get, Ndr $record) => 
                                $get('action_taken') === NdrAction::REATTEMPT->value && 
                                $record->shipment->delivery_attempts >= (int) app(\App\Services\SystemSettingService::class)->getSetting('max_delivery_attempts', 3)
                            ),

                        Forms\Components\Textarea::make('rto_reason')
                            ->label('RTO Reason')
                            ->visible(fn (Forms\Get $get) => $get('action_taken') === NdrAction::RTO->value)
                            ->required(fn (Forms\Get $get) => $get('action_taken') === NdrAction::RTO->value),

                        Forms\Components\Textarea::make('action_remarks')
                            ->label('Support Notes / Remarks')
                            ->nullable(),
                    ])
                    ->action(function (array $data, Ndr $record, NdrService $ndrService) {
                        $ndrService->resolveNdr($record, NdrAction::from($data['action_taken']), $data);
                    })
            ])
            ->bulkActions([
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
            'index' => Pages\ListNdrs::route('/'),
        ];
    }
}
