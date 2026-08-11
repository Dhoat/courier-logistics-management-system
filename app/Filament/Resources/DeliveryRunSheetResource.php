<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeliveryRunSheetResource\Pages;
use App\Filament\Resources\DeliveryRunSheetResource\RelationManagers;
use App\Models\DeliveryRunSheet;
use App\Models\User;
use App\Services\DrsService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DeliveryRunSheetResource extends Resource
{
    protected static ?string $model = DeliveryRunSheet::class;
    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationGroup = 'Operations';
    protected static ?string $modelLabel = 'Delivery Run Sheet (DRS)';
    protected static ?string $pluralModelLabel = 'Delivery Run Sheets (DRS)';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('driver_id')
                    ->placeholder('Search driver...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'mobile'])
                    ->optionsLimit(20)
                    
                    ->placeholder('Search driver...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'mobile'])
                    ->optionsLimit(20)
                    
                    ->label('Driver')
                    ->options(User::role('Delivery Staff')->pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\Select::make('branch_id')
                    ->placeholder('Search branch...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'code'])
                    ->optionsLimit(20)
                    ->preload()
                    ->placeholder('Search branch...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'code'])
                    ->optionsLimit(20)
                    ->preload()
                    ->relationship('branch', 'name')
                    ->required()
                    ->searchable(),
                Forms\Components\TextInput::make('vehicle_number')
                    ->maxLength(50),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('drs_number')
                    ->label('DRS No.')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('driver.name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('branch.name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'dispatched' => 'info',
                        'closed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('total_shipments')->label('Total'),
                Tables\Columns\TextColumn::make('delivered_count')->label('Delivered')->color('success'),
                Tables\Columns\TextColumn::make('pending_count')->label('Pending')->color('warning'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('dispatch')
                    ->label('Dispatch')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (DeliveryRunSheet $record) => $record->status === 'draft')
                    ->action(function (DeliveryRunSheet $record) {
                        \Illuminate\Support\Facades\Gate::authorize('dispatch', $record);
                        try {
                            app(DrsService::class)->dispatchDrs($record);
                            \Filament\Notifications\Notification::make()
                                ->title('Dispatched Successfully')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            \Filament\Notifications\Notification::make()
                                ->title('Dispatch Failed')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('close')
                    ->label('Close DRS')
                    ->icon('heroicon-o-check-circle')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->visible(fn (DeliveryRunSheet $record) => $record->status === 'dispatched')
                    ->action(function (DeliveryRunSheet $record) {
                        \Illuminate\Support\Facades\Gate::authorize('close', $record);
                        try {
                            app(DrsService::class)->closeDrs($record);
                            \Filament\Notifications\Notification::make()
                                ->title('Closed Successfully')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            \Filament\Notifications\Notification::make()
                                ->title('Closure Failed')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('print')
                    ->label('Print DRS')
                    ->icon('heroicon-o-printer')
                    ->url(fn (DeliveryRunSheet $record) => route('admin.print.label', ['type' => 'drs', 'id' => $record->id]))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\RestoreAction::make(),
                Tables\Actions\ForceDeleteAction::make()
                    ->action(function (DeliveryRunSheet $record) {
                        try {
                            $record->forceDelete();
                            Notification::make()->title('Deleted')->success()->send();
                        } catch (\Illuminate\Database\QueryException $e) {
                            if ($e->getCode() === '23000' || str_contains($e->getMessage(), 'foreign key constraint')) {
                                throw new \Exception('DRS cannot be deleted because operational history exists.');
                            }
                            throw $e;
                        } catch (\Exception $e) {
                            Notification::make()->title('Deletion Failed')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            try {
                                foreach ($records as $record) {
                                    $record->forceDelete();
                                }
                                Notification::make()->title('Deleted')->success()->send();
                            } catch (\Illuminate\Database\QueryException $e) {
                                if ($e->getCode() === '23000' || str_contains($e->getMessage(), 'foreign key constraint')) {
                                    throw new \Exception('DRS cannot be deleted because operational history exists.');
                                }
                                throw $e;
                            } catch (\Exception $e) {
                                Notification::make()->title('Deletion Failed')->body($e->getMessage())->danger()->send();
                            }
                        }),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ShipmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeliveryRunSheets::route('/'),
            'create' => Pages\CreateDeliveryRunSheet::route('/create'),
            'view' => Pages\ViewDeliveryRunSheet::route('/{record}'),
            'edit' => Pages\EditDeliveryRunSheet::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->with(['driver', 'branch']);

        $user = auth()->user();

        if ($user) {
            if ($user->hasRole('Branch Manager')) {
                $query->where('branch_id', $user->branch_id);
            } elseif ($user->hasRole('Hub Manager')) {
                $query->whereRaw('1 = 0'); // Hub Managers have no access to DRS
            } elseif ($user->hasRole('Delivery Staff')) {
                $query->where('driver_id', $user->id);
            }
        }

        return $query;
    }
}
