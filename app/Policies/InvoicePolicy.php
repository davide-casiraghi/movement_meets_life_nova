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

    /**
     * A proforma can be deleted; an invoice only when it is the last of its year (the numbering
     * stays without gaps): the others are cancelled with a credit note.
     */
    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->canAccessAccounting() && ($invoice->isProforma() || $invoice->isLastOfItsYear());
    }
}
