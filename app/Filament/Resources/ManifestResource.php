<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ManifestResource\Pages;
use App\Filament\Resources\ManifestResource\RelationManagers;
use App\Models\Manifest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ManifestResource extends Resource
{
    protected static ?string $model = Manifest::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-duplicate';
    protected static ?string $navigationGroup = 'Operations';

    public static function form(Form $form): Form
    {
        return $form
            ->disabled(fn (?Manifest $record) => $record && $record->status && $record->status->code !== 'DRAFT')
            ->schema([
                Forms\Components\TextInput::make('manifest_number')
                    ->disabled()
                    ->dehydrated(false)
                    ->placeholder('Auto-generated'),
                    
                Forms\Components\MorphToSelect::make('source')
                    ->label('Source Hub/Branch')
                    ->types([
                        Forms\Components\MorphToSelect\Type::make(\App\Models\Hub::class)->titleAttribute('name')->label('Hub'),
                        Forms\Components\MorphToSelect\Type::make(\App\Models\Branch::class)->titleAttribute('name')->label('Branch'),
                    ])
                    ->required()
                    ->searchable(),

                Forms\Components\MorphToSelect::make('destination')
                    ->label('Destination Hub/Branch')
                    ->types([
                        Forms\Components\MorphToSelect\Type::make(\App\Models\Hub::class)->titleAttribute('name')->label('Hub'),
                        Forms\Components\MorphToSelect\Type::make(\App\Models\Branch::class)->titleAttribute('name')->label('Branch'),
                    ])
                    ->required()
                    ->searchable(),

                Forms\Components\Select::make('transport_mode')
                    ->options([
                        'ROAD' => 'Road',
                        'AIR' => 'Air',
                        'SURFACE' => 'Surface',
                        'RAIL' => 'Rail',
                    ])
                    ->default('ROAD')
                    ->required(),

                Forms\Components\TextInput::make('vehicle_number')
                    ->maxLength(255),

                Forms\Components\Textarea::make('remarks')
                    ->maxLength(65535)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('manifest_number')->searchable(),
                Tables\Columns\TextColumn::make('source.name')->label('Source')->searchable(),
                Tables\Columns\TextColumn::make('destination.name')->label('Destination')->searchable(),
                Tables\Columns\TextColumn::make('shipment_count')->label('Shipments')->sortable(),
                Tables\Columns\TextColumn::make('status.name')->badge(),
                Tables\Columns\TextColumn::make('createdBy.name')->label('Created By')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn (Manifest $record) => $record->status && $record->status->code === 'DRAFT'),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Manifest $record) => $record->status && in_array($record->status->code, ['DRAFT', 'CANCELLED'])),
                
                Tables\Actions\Action::make('sealManifest')
                    ->label('Seal')
                    ->icon('heroicon-o-lock-closed')
                    ->color('warning')
                    ->visible(fn (Manifest $record) => $record->status && $record->status->code === 'DRAFT')
                    ->action(function (Manifest $record) {
                        \Illuminate\Support\Facades\Gate::authorize('seal', $record);
                        app(\App\Services\ManifestService::class)->sealManifest($record->id, auth()->id());
                    })
                    ->requiresConfirmation(),
                    
                Tables\Actions\Action::make('dispatchManifest')
                    ->label('Dispatch')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn (Manifest $record) => $record->status && $record->status->code === 'SEALED')
                    ->action(function (Manifest $record) {
                        \Illuminate\Support\Facades\Gate::authorize('dispatch', $record);
                        app(\App\Services\ManifestService::class)->dispatchManifest($record->id, auth()->id());
                    })
                    ->requiresConfirmation(),
                    
                Tables\Actions\Action::make('receiveManifest')
                    ->label('Receive')
                    ->icon('heroicon-o-inbox-arrow-down')
                    ->color('success')
                    ->visible(fn (Manifest $record) => $record->status && $record->status->code === 'DISPATCHED')
                    ->action(function (Manifest $record) {
                        \Illuminate\Support\Facades\Gate::authorize('receive', $record);
                        app(\App\Services\ManifestService::class)->receiveManifest($record->id, auth()->id());
                    })
                    ->requiresConfirmation(),
                    
                Tables\Actions\Action::make('cancelManifest')
                    ->label('Cancel')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Manifest $record) => $record->status && $record->status->code === 'DRAFT')
                    ->action(function (Manifest $record) {
                        \Illuminate\Support\Facades\Gate::authorize('cancel', $record);
                        app(\App\Services\ManifestService::class)->cancelManifest($record->id, auth()->id());
                    })
                    ->requiresConfirmation(),

                Tables\Actions\Action::make('print_manifest')
                    ->label('Print Manifest')
                    ->icon('heroicon-o-printer')
                    ->url(fn ($record) => route('admin.print.label', ['type' => 'manifest', 'id' => $record->id]))
                    ->openUrlInNewTab(),

                Tables\Actions\RestoreAction::make(),

            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulk_print_manifests')
                        ->label('Print Manifests')
                        ->icon('heroicon-o-printer')
                        ->action(fn (\Illuminate\Database\Eloquent\Collection $records) => 
                            redirect()->to(route('admin.print.bulk', [
                                'type' => 'manifest', 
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
            RelationManagers\ManifestShipmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListManifests::route('/'),
            'create' => Pages\CreateManifest::route('/create'),
            'view' => Pages\ViewManifest::route('/{record}'),
            'edit' => Pages\EditManifest::route('/{record}/edit'),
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
                'status',
                'createdBy'
            ]);
        $user = auth()->user();

        if ($user->hasRole('Branch Manager')) {
            $query->where(function ($q) use ($user) {
                $q->where(function($sub) use ($user) {
                    $sub->where('source_type', \App\Models\Branch::class)
                        ->where('source_id', $user->branch_id);
                })->orWhere(function($sub) use ($user) {
                    $sub->where('destination_type', \App\Models\Branch::class)
                        ->where('destination_id', $user->branch_id);
                });
            });
        } elseif ($user->hasRole('Hub Manager')) {
            $query->where(function ($q) use ($user) {
                $q->where(function($sub) use ($user) {
                    $sub->where('source_type', \App\Models\Hub::class)
                        ->where('source_id', $user->hub_id);
                })->orWhere(function($sub) use ($user) {
                    $sub->where('destination_type', \App\Models\Hub::class)
                        ->where('destination_id', $user->hub_id);
                });
            });
        }

        return $query;
    }
}
