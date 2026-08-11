<?php

namespace App\Filament\Pages;

use App\Models\Bag;
use App\Jobs\ProcessBulkScans;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ScanOperations extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-qr-code';
    protected static ?string $navigationLabel = 'Scan Operations';
    protected static ?string $title = 'Bulk Scan Operations';
    protected static string $view = 'filament.pages.scan-operations';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('scan_type')
                    ->label('Scan Type')
                    ->options([
                        'OUT_SCAN' => 'OUT SCAN (Dispatch)',
                        'IN_SCAN' => 'IN SCAN (Receive)',
                    ])
                    ->required()
                    ->reactive(),
                
                Select::make('bag_id')
                    ->label('Select Bag')
                    ->options(function () {
                        // For OUT_SCAN, user must select a DISPATCHED bag. 
                        // To allow assigning to a bag, wait, OUT_SCAN requires BAGGED status and Bag=DISPATCHED.
                        // Actually, operations scan shipments OUT by selecting a Bag.
                        return Bag::whereHas('status', fn($q) => $q->where('code', 'DISPATCHED'))->pluck('bag_number', 'id');
                    })
                    ->searchable()
                    ->required(fn ($get) => $get('scan_type') === 'OUT_SCAN')
                    ->visible(fn ($get) => $get('scan_type') === 'OUT_SCAN'),

                Textarea::make('barcodes')
                    ->label('AWB Barcodes (One per line)')
                    ->rows(10)
                    ->required()
                    ->helperText('Scan or paste AWB numbers separated by newlines.'),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('submit')
                ->label('Process Scans')
                ->submit('submit'),
        ];
    }

    public function submit(): void
    {
        $data = $this->form->getState();
        
        $barcodes = array_filter(array_map('trim', explode("\n", $data['barcodes'])));
        
        if (empty($barcodes)) {
            Notification::make()->title('No valid barcodes found.')->danger()->send();
            return;
        }

        // We lookup shipment IDs by awb_number
        $shipments = \App\Models\Shipment::whereIn('awb_number', $barcodes)->get();
        
        if ($shipments->isEmpty()) {
            Notification::make()->title('None of the scanned AWBs were found.')->danger()->send();
            return;
        }

        $shipmentIds = $shipments->pluck('id')->toArray();
        $bagId = $data['bag_id'] ?? null;
        $scanType = $data['scan_type'];
        $user = auth()->user();

        // Dispatch background job
        ProcessBulkScans::dispatch($shipmentIds, $scanType, $bagId, $user);

        Notification::make()
            ->title(count($shipmentIds) . ' shipments queued for processing.')
            ->success()
            ->send();

        $this->form->fill(['scan_type' => $scanType, 'bag_id' => $bagId]); // Reset barcodes but keep options
    }
}
