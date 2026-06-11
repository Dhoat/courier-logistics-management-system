<?php
namespace App\Filament\Resources\InvoiceResource\Pages;
use App\Filament\Resources\InvoiceResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateInvoice extends CreateRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // Use InvoiceService to generate invoice for a customer
        $service = app(\App\Services\InvoiceService::class);
        return $service->generateInvoice($data['customer_id'], []); // Optional: pass shipment IDs
    }
}
