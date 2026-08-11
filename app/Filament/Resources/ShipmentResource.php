<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShipmentResource\Pages;
use App\Filament\Resources\ShipmentResource\RelationManagers;
use App\Filament\Resources\ShipmentResource\RelationManagers\NdrsRelationManager;
use App\Filament\Resources\ShipmentResource\RelationManagers\RtoShipmentsRelationManager;
use App\Models\Shipment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use App\Services\PodService;
use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ShipmentResource extends Resource
{
    protected static ?string $model = Shipment::class;
    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationGroup = 'Operations';

    public static function checkDuplicateBookingWarning(Forms\Get $get)
    {
        $senderPhone = $get('sender_type') === \App\Enums\SenderType::WALK_IN->value 
            ? $get('sender_phone_snapshot') 
            : \App\Models\Customer::find($get('sender_id'))?->mobile;
            
        $receiverPhone = $get('receiver_phone');
        $destination = $get('destination_branch_id');

        if ($senderPhone && $receiverPhone && $destination) {
            $exists = \App\Models\Shipment::where('receiver_phone', $receiverPhone)
                ->where('destination_branch_id', $destination)
                ->where('created_at', '>=', now()->subMinutes(15))
                ->where(function ($q) use ($senderPhone) {
                    $q->where('sender_phone_snapshot', $senderPhone)
                      ->orWhereHas('sender', fn ($sq) => $sq->where('mobile', $senderPhone));
                })
                ->exists();

            if ($exists) {
                \Filament\Notifications\Notification::make()
                    ->warning()
                    ->title('Possible duplicate shipment found. Please verify before proceeding.')
                    ->send();
            }
        }
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('awb_number')
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Auto-generated upon creation.'),
                Forms\Components\DatePicker::make('shipment_date')
                    ->default(now()->toDateString())
                    ->disabled()
                    ->dehydrated(true)
                    ->required(),
                Forms\Components\Select::make('sender_type')
                    ->label('Booking Type')
                    ->placeholder('Select Booking Type')
                    ->selectablePlaceholder(false)
                    ->helperText('Choose whether the shipment is being created for a registered customer or a walk-in customer.')
                    ->options([
                        \App\Enums\SenderType::REGISTERED->value => \App\Enums\SenderType::REGISTERED->label(),
                        \App\Enums\SenderType::WALK_IN->value => \App\Enums\SenderType::WALK_IN->label(),
                    ])
                    ->default(fn () => auth()->user() instanceof \App\Models\Customer ? \App\Enums\SenderType::REGISTERED->value : \App\Enums\SenderType::WALK_IN->value)
                    ->hidden(fn () => auth()->user() instanceof \App\Models\Customer)
                    ->live()
                    ->required(),
                Forms\Components\Select::make('sender_id')
                    ->placeholder('Search customer by phone, name or email')
                    ->selectablePlaceholder(false)
                    ->searchable(['mobile', 'id', 'name', 'email'])
                    ->optionsLimit(20)
                    
                    ->label('Search Customer')
                    ->placeholder('Search customer by phone, name or email')
                    ->selectablePlaceholder(false)
                    ->searchable(['mobile', 'id', 'name', 'email'])
                    ->optionsLimit(20)
                    ->getSearchResultsUsing(function (string $search): array {
                        return \App\Models\Customer::query()
                            ->where('mobile', 'like', "{$search}%")
                            ->orWhere('id', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->limit(20)
                            ->get()
                            ->mapWithKeys(fn ($customer) => [$customer->id => "{$customer->name} ({$customer->mobile})"])
                            ->toArray();
                    })
                    ->getOptionLabelUsing(fn ($value): ?string => \App\Models\Customer::find($value) ? \App\Models\Customer::find($value)->name . ' (' . \App\Models\Customer::find($value)->mobile . ')' : null)
                    ->live()
                    ->required(fn (Forms\Get $get) => $get('sender_type') === \App\Enums\SenderType::REGISTERED->value)
                    ->visible(fn (Forms\Get $get) => $get('sender_type') === \App\Enums\SenderType::REGISTERED->value),
                Forms\Components\Fieldset::make('Customer Details')
                    ->visible(fn (Forms\Get $get) => $get('sender_type') === \App\Enums\SenderType::REGISTERED->value && $get('sender_id'))
                    ->schema([
                        Forms\Components\Placeholder::make('reg_name')
                            ->label('Name')
                            ->content(fn (Forms\Get $get) => \App\Models\Customer::find($get('sender_id'))?->name ?? '-'),
                        Forms\Components\Placeholder::make('reg_phone')
                            ->label('Phone')
                            ->content(fn (Forms\Get $get) => \App\Models\Customer::find($get('sender_id'))?->mobile ?? '-'),
                        Forms\Components\Placeholder::make('reg_gst')
                            ->label('GST Number')
                            ->content(fn (Forms\Get $get) => \App\Models\Customer::find($get('sender_id'))?->gst_number ?? '-'),
                        Forms\Components\Placeholder::make('reg_address')
                            ->label('Address')
                            ->content(fn (Forms\Get $get) => \App\Models\Customer::find($get('sender_id'))?->address ?? '-')
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Fieldset::make('Walk-in Sender Details')
                    ->visible(fn (Forms\Get $get) => $get('sender_type') === \App\Enums\SenderType::WALK_IN->value)
                    ->schema([
                        Forms\Components\TextInput::make('sender_name_snapshot')
                            ->label('Sender Name')
                            ->required(fn (Forms\Get $get) => $get('sender_type') === \App\Enums\SenderType::WALK_IN->value)
                            ->maxLength(255),
                        Forms\Components\TextInput::make('sender_phone_snapshot')
                            ->label('Sender Phone')
                            ->required(fn (Forms\Get $get) => $get('sender_type') === \App\Enums\SenderType::WALK_IN->value)
                            ->maxLength(255),
                        Forms\Components\TextInput::make('sender_email_snapshot')
                            ->label('Sender Email')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('sender_gst_snapshot')
                            ->label('GST Number')
                            ->maxLength(255),
                        Forms\Components\Textarea::make('sender_address_snapshot')
                            ->label('Sender Address')
                            ->columnSpanFull(),
                    ]),
                Forms\Components\TextInput::make('receiver_name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('receiver_phone')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Forms\Get $get) => self::checkDuplicateBookingWarning($get)),
                Forms\Components\Textarea::make('receiver_address')
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\Select::make('origin_branch_id')
                    ->placeholder('Search origin branch...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'code'])
                    ->optionsLimit(20)
                    ->preload()
                    ->placeholder('Search origin branch...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'code'])
                    ->optionsLimit(20)
                    ->preload()
                    ->relationship('originBranch', 'name')
                    ->required(),
                Forms\Components\Select::make('destination_branch_id')
                    ->placeholder('Search destination branch...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'code'])
                    ->optionsLimit(20)
                    ->preload()
                    ->placeholder('Search destination branch...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'code'])
                    ->optionsLimit(20)
                    ->preload()
                    ->relationship('destinationBranch', 'name')
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Forms\Get $get) => self::checkDuplicateBookingWarning($get)),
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
                    ->relationship('status', 'name', fn ($query) => $query->where('type', 'SHIPMENT_STATUS'))
                    ->disabled()
                    ->dehydrated(false)
                    ->hiddenOn('create'),
                Forms\Components\Select::make('parcel_type_id')
                    ->placeholder('Search parcel type...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'code', 'description'])
                    ->optionsLimit(20)
                    ->preload()
                    ->placeholder('Search parcel type...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'code', 'description'])
                    ->optionsLimit(20)
                    ->preload()
                    ->relationship('parcelType', 'name')
                    ->label('Parcel Type')
                    ->required(),
                Forms\Components\Hidden::make('weight_unit')
                    ->default(\App\Enums\WeightUnit::KG->value),
                Forms\Components\TextInput::make('weight')
                    ->label('Weight')
                    ->numeric()
                    ->required()
                    ->placeholder('Enter parcel weight')
                    ->hintIcon('heroicon-o-information-circle', tooltip: "Enter parcel weight.\n\nExamples:\n250 g = 0.25 kg\n500 g = 0.50 kg\n1 kg = 1.00 kg")
                    ->suffix(new \Illuminate\Support\HtmlString('
                        <select wire:model.live="data.weight_unit" class="border-0 bg-transparent py-0 pl-2 pr-7 text-gray-500 focus:ring-0 sm:text-sm" style="margin-right: -0.5rem;">
                            <option value="KG">kg</option>
                            <option value="GRAM">grams</option>
                        </select>
                    ')),
                Forms\Components\TextInput::make('charges')
                    ->numeric()
                    ->required(),
                Forms\Components\Select::make('assigned_driver_id')
                    ->placeholder('Search driver...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'mobile'])
                    ->optionsLimit(20)
                    
                    ->placeholder('Search driver...')
                    ->selectablePlaceholder(false)
                    ->searchable(['name', 'mobile'])
                    ->optionsLimit(20)
                    ->relationship('assignedDriver', 'name')
                    ->disabled()
                    ->dehydrated(false)
                    ->hiddenOn('create'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('awb_number')->searchable(),
                Tables\Columns\IconColumn::make('is_rto')->label('RTO')->boolean(),
                Tables\Columns\TextColumn::make('sender_name')
                    ->label('Sender')
                    ->getStateUsing(fn ($record) => $record->sender_type === \App\Enums\SenderType::WALK_IN ? $record->sender_name_snapshot . ' (Walk-in)' : $record->sender?->name)
                    ->searchable(query: function (Builder $query, string $search) {
                        return $query->whereHas('sender', function ($q) use ($search) {
                            $q->where('name', 'like', "%{$search}%");
                        })->orWhere('sender_name_snapshot', 'like', "%{$search}%");
                    }),
                Tables\Columns\TextColumn::make('receiver_name')->searchable(),
                Tables\Columns\TextColumn::make('originBranch.name')->label('Origin')->searchable(),
                Tables\Columns\TextColumn::make('destinationBranch.name')->label('Destination')->searchable(),
                Tables\Columns\TextColumn::make('status.name')->badge(),
                Tables\Columns\TextColumn::make('weight'),
                Tables\Columns\TextColumn::make('charges')->money('INR'),
                Tables\Columns\TextColumn::make('assignedDriver.name')->label('Driver')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('printLabel')
                    ->label('Print Label')
                    ->icon('heroicon-o-printer')
                    ->url(fn ($record) => route('admin.print.label', ['type' => 'awb', 'id' => $record->id]))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('generateTrackingLink')
                    ->label('Tracking Link')
                    ->icon('heroicon-o-link')
                    ->action(fn (Shipment $record) => null), // Placeholder
                
                // POD Actions
                Tables\Actions\Action::make('generateOtp')
                    ->label('Generate OTP')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->visible(fn (Shipment $record) => !$record->is_rto && $record->status?->code === ShipmentStatus::OUT_FOR_DELIVERY->value)
                    ->action(function (Shipment $record) {
                        \Illuminate\Support\Facades\Gate::authorize('deliver', $record);
                        try {
                            $otp = app(PodService::class)->generateOtp($record);
                            Notification::make()->title('OTP Generated')->body("OTP is: {$otp}")->success()->send();
                        } catch (\Exception $e) {
                            Notification::make()->title('Error')->body($e->getMessage())->danger()->send();
                        }
                    }),

                Tables\Actions\Action::make('out_scan')
                    ->label('Out Scan')
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->color('warning')
                    ->visible(fn (Shipment $record) => $record->status?->code === 'BAGGED')
                    ->form([
                        Forms\Components\Select::make('bag_id')
                            ->label('Select Bag')
                            ->options(function () {
                                return \App\Models\Bag::whereHas('status', fn($q) => $q->where('code', 'DISPATCHED'))->pluck('bag_number', 'id');
                            })
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (Shipment $record, array $data) {
                        \Illuminate\Support\Facades\Gate::authorize('update', $record);
                        try {
                            app(\App\Services\ScanService::class)->performOutScan($record->id, $data['bag_id'], auth()->user());
                            \Filament\Notifications\Notification::make()->title('Out Scan Successful')->success()->send();
                        } catch (\Exception $e) {
                            \Filament\Notifications\Notification::make()->title('Out Scan Failed')->body($e->getMessage())->danger()->send();
                        }
                    }),

                Tables\Actions\Action::make('in_scan')
                    ->label('In Scan')
                    ->icon('heroicon-o-arrow-left-on-rectangle')
                    ->color('success')
                    ->visible(fn (Shipment $record) => $record->status?->code === 'IN_TRANSIT')
                    ->requiresConfirmation()
                    ->action(function (Shipment $record) {
                        \Illuminate\Support\Facades\Gate::authorize('update', $record);
                        try {
                            app(\App\Services\ScanService::class)->performInScan($record->id, auth()->user());
                            \Filament\Notifications\Notification::make()->title('In Scan Successful')->success()->send();
                        } catch (\Exception $e) {
                            \Filament\Notifications\Notification::make()->title('In Scan Failed')->body($e->getMessage())->danger()->send();
                        }
                    }),

                Tables\Actions\Action::make('deliverShipment')
                    ->label('Deliver')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Shipment $record) => !$record->is_rto && $record->status?->code === ShipmentStatus::OUT_FOR_DELIVERY->value)
                    ->form([
                        Forms\Components\Select::make('delivery_proof_type')
                            ->options([
                                'OTP' => 'OTP',
                                'SIGNATURE' => 'Signature',
                                'OTP_SIGNATURE' => 'OTP & Signature',
                                'MANUAL_OVERRIDE' => 'Manual Override'
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('otp')
                            ->label('Enter OTP')
                            ->visible(fn (Forms\Get $get) => in_array($get('delivery_proof_type'), ['OTP', 'OTP_SIGNATURE'])),
                        Forms\Components\FileUpload::make('signature_file')
                            ->label('Signature')
                            ->image()
                            ->directory('signatures')
                            ->visible(fn (Forms\Get $get) => in_array($get('delivery_proof_type'), ['SIGNATURE', 'OTP_SIGNATURE'])),
                        Forms\Components\FileUpload::make('photo_file')
                            ->label('Delivery Photo')
                            ->image()
                            ->directory('delivery_photos'),
                    ])
                    ->action(function (Shipment $record, array $data) {
                        \Illuminate\Support\Facades\Gate::authorize('deliver', $record);
                        try {
                            $podService = app(PodService::class);
                            if (isset($data['otp'])) {
                                $podService->verifyOtp($record, $data['otp']);
                            }
                            
                            $deliveryData = [
                                'delivery_proof_type' => $data['delivery_proof_type'],
                                'signature_path' => $data['signature_file'] ?? null,
                                'photo_path' => $data['photo_file'] ?? null,
                            ];
                            
                            $podService->completeDelivery($record, $deliveryData);
                            Notification::make()->title('Shipment Delivered')->success()->send();
                        } catch (\Exception $e) {
                            Notification::make()->title('Delivery Failed')->body($e->getMessage())->danger()->send();
                        }
                    }),

                Tables\Actions\Action::make('convertToCustomer')
                    ->label('Convert to Customer')
                    ->icon('heroicon-o-user-plus')
                    ->color('warning')
                    ->visible(fn (Shipment $record) => $record->sender_type === \App\Enums\SenderType::WALK_IN && is_null($record->walkin_converted_at))
                    ->requiresConfirmation()
                    ->action(function (Shipment $record) {
                        \Illuminate\Support\Facades\Gate::authorize('update', $record);
                        try {
                            app(\App\Services\CustomerService::class)->convertWalkInCustomer($record);
                            Notification::make()->title('Converted Successfully')->success()->send();
                        } catch (\Exception $e) {
                            Notification::make()->title('Conversion Failed')->body($e->getMessage())->danger()->send();
                        }
                    }),

                Tables\Actions\Action::make('downloadPod')
                    ->label('Download POD')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('info')
                    ->visible(fn (Shipment $record) => $record->pod_generated_at !== null)
                    ->url(fn (Shipment $record) => route('api.v1.pod.download', ['id' => $record->id])) // assuming route exists or we will add it to web/api
                    ->openUrlInNewTab(),

                Tables\Actions\RestoreAction::make(),
                Tables\Actions\ForceDeleteAction::make()
                    ->action(function (Shipment $record) {
                        try {
                            $record->forceDelete();
                            Notification::make()->title('Deleted')->success()->send();
                        } catch (\Illuminate\Database\QueryException $e) {
                            if ($e->getCode() === '23000' || str_contains($e->getMessage(), 'foreign key constraint')) {
                                throw new \Exception('Shipment cannot be deleted because operational history exists.');
                            }
                            throw $e;
                        } catch (\Exception $e) {
                            Notification::make()->title('Deletion Failed')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulk_print_labels')
                        ->label('Print Labels')
                        ->icon('heroicon-o-printer')
                        ->action(fn (\Illuminate\Database\Eloquent\Collection $records) => 
                            redirect()->to(route('admin.print.bulk', [
                                'type' => 'awb', 
                                'ids' => $records->pluck('id')->join(',')
                            ]))
                        )
                        ->deselectRecordsAfterCompletion(),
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
                                    throw new \Exception('Shipment cannot be deleted because operational history exists.');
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
            RelationManagers\TrackingHistoriesRelationManager::class,
            RelationManagers\ShipmentScansRelationManager::class,
            NdrsRelationManager::class,
            RtoShipmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShipments::route('/'),
            'create' => Pages\CreateShipment::route('/create'),
            'view' => Pages\ViewShipment::route('/{record}'),
            'edit' => Pages\EditShipment::route('/{record}/edit'),
        ];
    }
    
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->with([
                'status',
                'customer',
                'originBranch',
                'destinationBranch',
                'assignedDriver',
                'sender'
            ]);

        $user = auth()->user();

        if ($user->hasRole('Branch Manager')) {
            $query->where(function ($q) use ($user) {
                $q->where('origin_branch_id', $user->branch_id)
                  ->orWhere('destination_branch_id', $user->branch_id);
            });
        } elseif ($user->hasRole('Hub Manager')) {
            $query->where(function ($q) use ($user) {
                $q->where('origin_hub_id', $user->hub_id)
                  ->orWhere('destination_hub_id', $user->hub_id);
            });
        } elseif ($user->hasRole('Delivery Staff')) {
            $query->where('assigned_driver_id', $user->id);
        }

        return $query;
    }
}
