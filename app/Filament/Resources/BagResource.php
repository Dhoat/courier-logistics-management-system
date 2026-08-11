<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BagResource\Pages;
use App\Filament\Resources\BagResource\RelationManagers;
use App\Models\Bag;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BagResource extends Resource
{
    protected static ?string $model = Bag::class;
    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationGroup = 'Operations';

    public static function form(Form $form): Form
    {
        return $form
            ->disabled(fn (?Bag $record) => $record && $record->status && $record->status->code !== 'OPEN')
            ->schema([
                Forms\Components\TextInput::make('bag_number')
                    ->disabled()
                    ->dehydrated(false),
                Forms\Components\TextInput::make('seal_number')
                    ->maxLength(255),
                Forms\Components\MorphToSelect::make('source')
                    ->types([
                        Forms\Components\MorphToSelect\Type::make(\App\Models\Branch::class)
                            ->titleAttribute('name'),
                        Forms\Components\MorphToSelect\Type::make(\App\Models\Hub::class)
                            ->titleAttribute('name'),
                    ])
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\MorphToSelect::make('destination')
                    ->types([
                        Forms\Components\MorphToSelect\Type::make(\App\Models\Branch::class)
                            ->titleAttribute('name'),
                        Forms\Components\MorphToSelect\Type::make(\App\Models\Hub::class)
                            ->titleAttribute('name'),
                    ])
                    ->searchable()
                    ->preload()
                    ->required(),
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
                    ->relationship('status', 'name', fn ($query) => $query->where('type', 'BAG_STATUS'))
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('bag_number')->searchable(),
                Tables\Columns\TextColumn::make('seal_number')->searchable(),
                Tables\Columns\TextColumn::make('shipment_count')->label('Shipments'),
                Tables\Columns\TextColumn::make('total_weight')->label('Weight'),
                Tables\Columns\TextColumn::make('source.name')->label('Source')->searchable(),
                Tables\Columns\TextColumn::make('destination.name')->label('Destination')->searchable(),
                Tables\Columns\TextColumn::make('status.name')->badge(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn (Bag $record) => $record->status && $record->status->code === 'OPEN'),
                Tables\Actions\Action::make('sealBag')
                    ->label('Seal')
                    ->icon('heroicon-o-lock-closed')
                    ->visible(fn (Bag $record) => $record->status && $record->status->code === 'OPEN')
                    ->form([
                        Forms\Components\TextInput::make('seal_number')->required()
                    ])
                    ->action(function (array $data, Bag $record) {
                        \Illuminate\Support\Facades\Gate::authorize('seal', $record);
                        app(\App\Services\BagService::class)->sealBag($record->id, \App\Models\LkpStatus::where('code', 'SEALED')->where('type', 'BAG_STATUS')->first()->id, $data['seal_number']);
                    }),
                Tables\Actions\Action::make('dispatchBag')
                    ->label('Dispatch')
                    ->icon('heroicon-o-paper-airplane')
                    ->visible(fn (Bag $record) => $record->status && $record->status->code === 'SEALED')
                    ->action(function (Bag $record) {
                        \Illuminate\Support\Facades\Gate::authorize('dispatch', $record);
                        app(\App\Services\BagService::class)->dispatchBag($record->id, \App\Models\LkpStatus::where('code', 'DISPATCHED')->where('type', 'BAG_STATUS')->first()->id, auth()->id());
                    })
                    ->requiresConfirmation(),
                Tables\Actions\Action::make('receiveBag')
                    ->label('Receive')
                    ->icon('heroicon-o-inbox-arrow-down')
                    ->visible(fn (Bag $record) => $record->status && $record->status->code === 'DISPATCHED')
                    ->action(function (Bag $record) {
                        \Illuminate\Support\Facades\Gate::authorize('receive', $record);
                        app(\App\Services\BagService::class)->receiveBag($record->id, \App\Models\LkpStatus::where('code', 'RECEIVED')->where('type', 'BAG_STATUS')->first()->id, auth()->id());
                    })
                    ->requiresConfirmation(),
                Tables\Actions\Action::make('cancelBag')
                    ->label('Cancel')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Bag $record) => $record->status && $record->status->code === 'OPEN')
                    ->action(function (Bag $record) {
                        \Illuminate\Support\Facades\Gate::authorize('cancel', $record);
                        app(\App\Services\BagService::class)->cancelBag($record->id, auth()->id());
                    })
                    ->requiresConfirmation(),
                Tables\Actions\Action::make('print_bag')
                    ->label('Print Bag Label')
                    ->icon('heroicon-o-printer')
                    ->url(fn ($record) => route('admin.print.label', ['type' => 'bag', 'id' => $record->id]))
                    ->openUrlInNewTab(),

                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Bag $record) => $record->status && in_array($record->status->code, ['OPEN', 'CANCELLED'])),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulk_print_bags')
                        ->label('Print Bags')
                        ->icon('heroicon-o-printer')
                        ->action(fn (\Illuminate\Database\Eloquent\Collection $records) => 
                            redirect()->to(route('admin.print.bulk', [
                                'type' => 'bag', 
                                'ids' => $records->pluck('id')->join(',')
                            ]))
                        )
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\BagShipmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBags::route('/'),
            'create' => Pages\CreateBag::route('/create'),
            'view' => Pages\ViewBag::route('/{record}'),
            'edit' => Pages\EditBag::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery()
            ->withoutGlobalScopes([
                \Illuminate\Database\Eloquent\SoftDeletingScope::class,
            ])
            ->with([
                'source',
                'destination',
                'status'
            ]);
        $user = auth()->user();

        if ($user->hasRole('Branch Manager')) {
            $query->where(function ($q) use ($user) {
                $q->where(function ($sq) use ($user) {
                    $sq->where('source_type', \App\Models\Branch::class)
                       ->where('source_id', $user->branch_id);
                })->orWhere(function ($dq) use ($user) {
                    $dq->where('destination_type', \App\Models\Branch::class)
                       ->where('destination_id', $user->branch_id);
                });
            });
        } elseif ($user->hasRole('Hub Manager')) {
            $query->where(function ($q) use ($user) {
                $q->where(function ($sq) use ($user) {
                    $sq->where('source_type', \App\Models\Hub::class)
                       ->where('source_id', $user->hub_id);
                })->orWhere(function ($dq) use ($user) {
                    $dq->where('destination_type', \App\Models\Hub::class)
                       ->where('destination_id', $user->hub_id);
                });
            });
        }

        return $query;
    }
}
