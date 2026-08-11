<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RateCardResource\Pages;
use App\Models\RateCard;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Notifications\Notification;
use App\Filament\Resources\RateCardResource\Pages\ListActivities;

class RateCardResource extends Resource
{
    protected static ?string $model = RateCard::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationGroup = 'Pricing Engine';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Routing & Scope')
                    ->schema([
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
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('Leave empty for global rates'),
                        Forms\Components\Select::make('service_type_id')
                    ->placeholder('Select service type...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name'])
                    ->optionsLimit(20)
                    ->preload()
                    ->placeholder('Select service type...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name'])
                    ->optionsLimit(20)
                    ->preload()
                            ->relationship('serviceType', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('origin_zone_id')
                    ->placeholder('Select origin zone...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name'])
                    ->optionsLimit(20)
                    ->preload()
                    ->placeholder('Select origin zone...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name'])
                    ->optionsLimit(20)
                    ->preload()
                            ->relationship('originZone', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('destination_zone_id')
                    ->placeholder('Select destination zone...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name'])
                    ->optionsLimit(20)
                    ->preload()
                    ->placeholder('Select destination zone...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name'])
                    ->optionsLimit(20)
                    ->preload()
                            ->relationship('destinationZone', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                    ])->columns(2),

                Forms\Components\Section::make('Pricing & Weight Slabs')
                    ->schema([
                        Forms\Components\TextInput::make('weight_slab_min')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01),
                        Forms\Components\TextInput::make('weight_slab_max')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01)
                            ->gt('weight_slab_min')
                            ->rule(function (Forms\Get $get, ?RateCard $record) {
                                return function (string $attribute, $value, \Closure $fail) use ($get, $record) {
                                    $min = $get('weight_slab_min');
                                    $max = $value;
                                    
                                    $query = RateCard::query()
                                        ->where('service_type_id', $get('service_type_id'))
                                        ->where('origin_zone_id', $get('origin_zone_id'))
                                        ->where('destination_zone_id', $get('destination_zone_id'))
                                        ->where('customer_id', $get('customer_id'))
                                        ->where(function($q) use ($get) {
                                            $from = $get('effective_from');
                                            $to = $get('effective_to');
                                            if ($from && $to) {
                                                $q->where(function($q2) use ($from, $to) {
                                                    $q2->whereBetween('effective_from', [$from, $to])
                                                       ->orWhereBetween('effective_to', [$from, $to])
                                                       ->orWhere(function($q3) use ($from, $to) {
                                                           $q3->where('effective_from', '<=', $from)
                                                              ->where('effective_to', '>=', $to);
                                                       });
                                                });
                                            } elseif ($from) {
                                                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $from);
                                            } elseif ($to) {
                                                $q->whereNull('effective_from')->orWhere('effective_from', '<=', $to);
                                            }
                                        });

                                    if ($record) {
                                        $query->where('id', '!=', $record->id);
                                    }

                                    $overlap = $query->where(function($q) use ($min, $max) {
                                        $q->whereBetween('weight_slab_min', [$min, $max])
                                          ->orWhereBetween('weight_slab_max', [$min, $max])
                                          ->orWhere(function($q2) use ($min, $max) {
                                              $q2->where('weight_slab_min', '<=', $min)
                                                 ->where('weight_slab_max', '>=', $max);
                                          });
                                    })->exists();

                                    if ($overlap) {
                                        $fail('The weight slab overlaps with an existing rate card for this route and effective period.');
                                    }
                                };
                            }),
                        Forms\Components\TextInput::make('base_rate')
                            ->required()
                            ->numeric()
                            ->minValue(0),
                        Forms\Components\TextInput::make('additional_weight_rate')
                            ->required()
                            ->numeric()
                            ->minValue(0),
                    ])->columns(2),

                Forms\Components\Section::make('Versioning & Status')
                    ->schema([
                        Forms\Components\DatePicker::make('effective_from')
                            ->nullable(),
                        Forms\Components\DatePicker::make('effective_to')
                            ->nullable()
                            ->afterOrEqual('effective_from')
                            ->rule(function (Forms\Get $get, ?RateCard $record) {
                                return function (string $attribute, $value, \Closure $fail) use ($get, $record) {
                                    if (!$get('is_active')) return;
                                    
                                    // Check if another active version exists for this pricing combination in this period
                                    $query = RateCard::query()
                                        ->where('service_type_id', $get('service_type_id'))
                                        ->where('origin_zone_id', $get('origin_zone_id'))
                                        ->where('destination_zone_id', $get('destination_zone_id'))
                                        ->where('customer_id', $get('customer_id'))
                                        ->where('weight_slab_min', $get('weight_slab_min'))
                                        ->where('weight_slab_max', $get('weight_slab_max'))
                                        ->where('is_active', true);

                                    if ($record) {
                                        $query->where('id', '!=', $record->id);
                                    }

                                    $from = $get('effective_from');
                                    $to = $value; // effective_to
                                    
                                    if ($from && $to) {
                                        $query->where(function($q) use ($from, $to) {
                                            $q->whereBetween('effective_from', [$from, $to])
                                              ->orWhereBetween('effective_to', [$from, $to])
                                              ->orWhere(function($q2) use ($from, $to) {
                                                  $q2->where('effective_from', '<=', $from)
                                                     ->where('effective_to', '>=', $to);
                                              });
                                        });
                                    } else {
                                        // Simplified overlap check for null dates
                                        $query->where(function($q) use ($from, $to) {
                                            if ($from) {
                                                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $from);
                                            } elseif ($to) {
                                                $q->whereNull('effective_from')->orWhere('effective_from', '<=', $to);
                                            } else {
                                                $q->whereNull('effective_from')->whereNull('effective_to');
                                            }
                                        });
                                    }

                                    if ($query->exists()) {
                                        $fail('Another active rate card version already exists for this combination and effective period.');
                                    }
                                };
                            }),
                        Forms\Components\Toggle::make('is_active')
                            ->default(true),
                    ])->columns(3),

                Forms\Components\Section::make('Surcharges')
                    ->schema([
                        Forms\Components\Repeater::make('surcharges')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('type')
                                    ->options([
                                        'COD' => 'COD (Cash on Delivery)',
                                        'FUEL' => 'Fuel Surcharge',
                                        'OTHER' => 'Other Surcharge',
                                    ])
                                    ->required(),
                                Forms\Components\Select::make('value_type')
                                    ->options([
                                        'PERCENTAGE' => 'Percentage (%)',
                                        'FLAT' => 'Flat Amount',
                                    ])
                                    ->required(),
                                Forms\Components\TextInput::make('value')
                                    ->required()
                                    ->numeric()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('min_charge')
                                    ->numeric()
                                    ->nullable(),
                                Forms\Components\TextInput::make('max_charge')
                                    ->numeric()
                                    ->nullable()
                                    ->gt('min_charge'),
                            ])
                            ->columns(5)
                            ->columnSpanFull()
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Customer')
                    ->default('Global')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('serviceType.name')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('originZone.name')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('destinationZone.name')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('weight_slab_min')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('weight_slab_max')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('base_rate')
                    ->money(fn() => app(\App\Services\RateCardService::class)->getBaseCurrency())
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('service_type_id')
                    ->relationship('serviceType', 'name')
                    ->label('Service Type'),
                Tables\Filters\SelectFilter::make('customer_id')
                    ->relationship('customer', 'name')
                    ->label('Customer'),
                Tables\Filters\TernaryFilter::make('is_active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('test_calculation')
                    ->label('Test Rate')
                    ->icon('heroicon-o-calculator')
                    ->form([
                        Forms\Components\TextInput::make('chargeable_weight')
                            ->numeric()
                            ->required(),
                        Forms\Components\TextInput::make('cod_amount')
                            ->numeric()
                            ->default(0),
                    ])
                    ->action(function (RateCard $record, array $data) {
                        $service = app(\App\Services\RateCardService::class);
                        $result = $service->calculateTotalCharges(
                            $record, 
                            $data['chargeable_weight'], 
                            0, // volumetric already handled if chargeable_weight is explicit
                            $data['cod_amount'] > 0 ? ['COD'] : [],
                            $data['cod_amount']
                        );
                        
                        Notification::make()
                            ->title('Calculation Result')
                            ->body("Base: {$result['breakdown']['base_freight']} | COD: {$result['breakdown']['cod_surcharge']} | Total: {$result['total_charges']} {$result['currency']}")
                            ->success()
                            ->send();
                    })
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
            'index' => Pages\ListRateCards::route('/'),
            'create' => Pages\CreateRateCard::route('/create'),
            'edit' => Pages\EditRateCard::route('/{record}/edit'),
            'activities' => ListActivities::route('/{record}/activities'),
        ];
    }
}
