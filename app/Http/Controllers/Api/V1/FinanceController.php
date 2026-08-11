<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\CustomerLedger;
use App\Models\CodSettlement;
use App\Services\BillingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FinanceController extends Controller
{
    protected BillingService $billingService;

    public function __construct(BillingService $billingService)
    {
        $this->billingService = $billingService;
    }

    public function getInvoices(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $query = Invoice::with(['status', 'items']);
        
        if ($user->hasRole('customer')) {
            $query->where('customer_id', $user->id);
        }

        return response()->json($query->paginate());
    }

    public function getInvoice(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        
        $query = Invoice::with(['status', 'items', 'payments', 'customer']);
        
        if ($user->hasRole('customer')) {
            $query->where('customer_id', $user->id);
        }

        $invoice = $query->findOrFail($id);

        return response()->json($invoice);
    }

    public function downloadInvoice(Request $request, string $id)
    {
        $user = $request->user();
        
        $query = Invoice::query();
        
        if ($user->hasRole('customer')) {
            $query->where('customer_id', $user->id);
        }

        $invoice = $query->findOrFail($id);
        
        $pdf = $this->billingService->generateInvoicePdf($invoice);
        
        return $pdf->download("invoice_{$invoice->invoice_number}.pdf");
    }

    public function getLedger(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $query = CustomerLedger::query()->latest('created_at')->orderBy('id', 'desc');
        
        if ($user->hasRole('customer')) {
            $query->where('customer_id', $user->id);
        } elseif ($request->has('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        return response()->json($query->paginate());
    }

    public function getCodSettlements(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $query = CodSettlement::with('items');
        
        if ($user->hasRole('customer')) {
            $query->where('customer_id', $user->id);
        }

        return response()->json($query->paginate());
    }
}
