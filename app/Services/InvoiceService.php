<?php

namespace App\Services;

use App\Repositories\Contracts\InvoiceRepositoryInterface;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\DB;
use Exception;

class InvoiceService
{
    protected InvoiceRepositoryInterface $invoiceRepository;

    public function __construct(InvoiceRepositoryInterface $invoiceRepository)
    {
        $this->invoiceRepository = $invoiceRepository;
    }

    /**
     * Generates a new invoice and populates its line items based on provided shipments.
     * Validates business rules before generation.
     */
    public function generateInvoice(array $customerData, array $shipments, string $statusId): Invoice
    {
        return DB::transaction(function () use ($customerData, $shipments, $statusId) {
            
            // 1. Validate Billing Data
            if (empty($shipments)) {
                throw new Exception("Cannot generate an invoice without active shipments.");
            }

            $totalAmount = 0;
            foreach ($shipments as $shipment) {
                $totalAmount += (float) ($shipment['charges'] ?? 0);
            }

            if ($totalAmount <= 0) {
                throw new Exception("Total invoice amount must be greater than zero.");
            }

            // Generate a unique invoice number (Ideally hooked up to NumberSequence in the future)
            $invoiceNumber = 'INV-' . strtoupper(uniqid());

            // 2. Generate Invoice Header
            $invoice = $this->invoiceRepository->create([
                'invoice_number' => $invoiceNumber,
                'customer_id' => $customerData['id'],
                'total_amount' => $totalAmount,
                'status_id' => $statusId,
                'issue_date' => now(),
                'due_date' => now()->addDays(15), // Standard Net 15 terms
            ]);

            // 3. Generate Invoice Items
            foreach ($shipments as $shipment) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'shipment_id' => $shipment['id'],
                    'description' => "Delivery charges for AWB: " . ($shipment['awb_number'] ?? 'N/A'),
                    'amount' => $shipment['charges'] ?? 0,
                ]);
            }

            return $invoice;
        });
    }

    /**
     * Calculates the estimated charges for a shipment based on its attributes.
     */
    public function calculateCharges(array $shipmentAttributes): float
    {
        // Future business logic: Map to RateCard, Zones, and Parcel Type
        $weight = $shipmentAttributes['weight'] ?? 1.0;
        
        // Placeholder fixed rate logic
        $baseRate = 10.00;
        
        return $baseRate * $weight;
    }
}
