<?php

namespace App\Policies;

use App\Models\Invoice;
use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\Customer;

class InvoicePolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        if ($user instanceof Customer) return true;
        
        if (method_exists($user, 'hasRole') && $user->hasRole('Customer Support')) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('view invoices');
    }

    public function view(Authenticatable $user, Invoice $invoice): bool
    {
        if ($user instanceof Customer) {
            return $invoice->customer_id === $user->id;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Customer Support')) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('view invoices');
    }

    public function create(Authenticatable $user): bool
    {
        if ($user instanceof Customer) return false;
        return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('create invoices');
    }

    public function update(Authenticatable $user, Invoice $invoice): bool
    {
        return false; // Invoices are immutable
    }

    public function delete(Authenticatable $user, Invoice $invoice): bool
    {
        return false; // Invoices are immutable
    }

    public function forceDelete(Authenticatable $user, Invoice $invoice): bool
    {
        return false; // Invoices are immutable
    }
}
