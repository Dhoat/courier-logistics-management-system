<?php

namespace App\Repositories\Eloquent;

use App\Models\Invoice;
use App\Repositories\Contracts\InvoiceRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class InvoiceRepository extends BaseRepository implements InvoiceRepositoryInterface
{
    public function __construct(Invoice $model)
    {
        parent::__construct($model);
    }

    public function findByInvoiceNumber(string $invoiceNumber)
    {
        return $this->model->where('invoice_number', $invoiceNumber)->first();
    }

    public function getInvoicesByCustomer(string $customerId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->where('customer_id', $customerId)
                           ->orderBy('created_at', 'desc')
                           ->paginate($perPage);
    }
}
