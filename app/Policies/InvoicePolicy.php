<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Invoice;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->hasRole('Customer Support')) return false;
        return $user->hasPermissionTo('view invoices');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->hasRole('Customer Support')) return false;
        return $user->hasPermissionTo('view invoices');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create invoices');
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->hasPermissionTo('edit invoices');
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->hasPermissionTo('delete invoices');
    }
}
