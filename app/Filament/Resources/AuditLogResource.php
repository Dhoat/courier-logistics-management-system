<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages;
use App\Models\AuditLog;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationGroup = 'Settings';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('id')
                    ->disabled(),
                Forms\Components\TextInput::make('user_id')
                    ->disabled(),
                Forms\Components\TextInput::make('role_name')
                    ->disabled(),
                Forms\Components\TextInput::make('module')
                    ->disabled(),
                Forms\Components\TextInput::make('entity_type')
                    ->disabled(),
                Forms\Components\TextInput::make('entity_id')
                    ->disabled(),
                Forms\Components\TextInput::make('action')
                    ->disabled(),
                Forms\Components\TextInput::make('ip_address')
                    ->disabled(),
                Forms\Components\TextInput::make('user_agent')
                    ->disabled(),
                Forms\Components\TextInput::make('request_id')
                    ->disabled(),
                Forms\Components\DateTimePicker::make('created_at')
                    ->disabled(),
                Forms\Components\Textarea::make('description')
                    ->columnSpanFull()
                    ->disabled(),
                Forms\Components\KeyValue::make('old_values')
                    ->columnSpanFull()
                    ->disabled(),
                Forms\Components\KeyValue::make('new_values')
                    ->columnSpanFull()
                    ->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('role_name')
                    ->label('Role')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('module')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('action')
                    ->searchable()
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'CREATE' => 'success',
                        'UPDATE' => 'warning',
                        'STATUS_CHANGE' => 'info',
                        'LOGIN' => 'success',
                        'LOGOUT' => 'gray',
                        'SOFT_DELETE' => 'danger',
                        'RESTORE' => 'success',
                        'FORCE_DELETE' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('entity_id')
                    ->label('Entity ID')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->searchable(),
            ])
            ->filters([
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from'),
                        Forms\Components\DatePicker::make('created_until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
                Tables\Filters\SelectFilter::make('module')
                    ->options([
                        'Shipment' => 'Shipment',
                        'Manifest' => 'Manifest',
                        'Bag' => 'Bag',
                        'DRS' => 'DRS',
                        'NDR' => 'NDR',
                        'Invoice' => 'Invoice',
                        'User' => 'User',
                        'Authentication' => 'Authentication',
                    ]),
                Tables\Filters\SelectFilter::make('action')
                    ->options([
                        'CREATE' => 'CREATE',
                        'UPDATE' => 'UPDATE',
                        'STATUS_CHANGE' => 'STATUS_CHANGE',
                        'LOGIN' => 'LOGIN',
                        'LOGOUT' => 'LOGOUT',
                        'SOFT_DELETE' => 'SOFT_DELETE',
                        'RESTORE' => 'RESTORE',
                        'FORCE_DELETE' => 'FORCE_DELETE',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                // Read-only
            ])
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ListAuditLogs::route('/'),
            'view' => Pages\ViewAuditLog::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
