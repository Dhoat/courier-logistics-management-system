<?php

namespace App\Observers;

use App\Models\Invoice;
use App\Services\AuditService;

class InvoiceObserver
{
    private AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function created(Invoice $invoice): void
    {
        $this->auditService->log(
            'Invoice',
            'CREATE',
            Invoice::class,
            $invoice->invoice_number ?? $invoice->id,
            null,
            $invoice->toArray()
        );
    }

    public function updated(Invoice $invoice): void
    {
        $changes = $invoice->getChanges();
        $original = array_intersect_key($invoice->getOriginal(), $changes);

        if (count($changes) === 1 && isset($changes['updated_at'])) {
            return;
        }

        $action = isset($changes['status_id']) ? 'STATUS_CHANGE' : 'UPDATE';

        $this->auditService->log(
            'Invoice',
            $action,
            Invoice::class,
            $invoice->invoice_number ?? $invoice->id,
            $original,
            $changes
        );
    }
}
