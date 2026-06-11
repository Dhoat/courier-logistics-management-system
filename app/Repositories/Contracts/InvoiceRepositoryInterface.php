<?php

namespace App\Repositories\Contracts;

use Illuminate\Pagination\LengthAwarePaginator;

interface InvoiceRepositoryInterface extends BaseRepositoryInterface
{
    public function findByInvoiceNumber(string $invoiceNumber);
    public function getInvoicesByCustomer(string $customerId, int $perPage = 15): LengthAwarePaginator;
}
