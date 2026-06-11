<?php
namespace App\Filament\Resources\InvoiceResource\Pages;
use App\Filament\Resources\InvoiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
            Actions\Action::make('generateInvoices')
                ->label('Batch Generate Invoices')
                ->icon('heroicon-o-cog')
                ->action(fn () => null) // To be implemented with bulk InvoiceService
        ];
    }
}
