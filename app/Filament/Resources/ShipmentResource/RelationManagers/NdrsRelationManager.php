<?php

namespace App\Filament\Resources\ShipmentResource\RelationManagers;

use App\Enums\NdrStatus;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class NdrsRelationManager extends RelationManager
{
    protected static string $relationship = 'ndrs';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('reason_name_snapshot')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('reason_name_snapshot')
            ->columns([
                Tables\Columns\TextColumn::make('reason_name_snapshot')
                    ->label('Reason'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (NdrStatus $state): string => match ($state) {
                        NdrStatus::OPEN => 'warning',
                        NdrStatus::PENDING_CUSTOMER_RESPONSE => 'info',
                        NdrStatus::RESOLVED => 'success',
                        NdrStatus::CONVERTED_TO_RTO => 'danger',
                    }),
                Tables\Columns\TextColumn::make('action_taken')
                    ->label('Resolution Action'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                // We do not create NDRs via Filament, Driver API or Action will do it
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                //
            ]);
    }
}
