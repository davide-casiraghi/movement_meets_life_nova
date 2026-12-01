<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

/** Invoices show treatments of patients: physiotherapists only, like the clinical data. */
class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAccounting();
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->canAccessAccounting();
    }

    public function create(User $user): bool
    {
        return $user->canAccessAccounting();
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->canAccessAccounting();
    }

    /** Issued invoices are never deleted (a credit note cancels them); a proforma can be. */
    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->canAccessAccounting() && $invoice->isProforma();
    }
}
