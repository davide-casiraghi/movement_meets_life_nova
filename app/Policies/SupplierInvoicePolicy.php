<?php

namespace App\Policies;

use App\Models\SupplierInvoice;
use App\Models\User;

/** The accounting of the practice: physiotherapists only. */
class SupplierInvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAccounting();
    }

    public function create(User $user): bool
    {
        return $user->canAccessAccounting();
    }

    public function update(User $user, SupplierInvoice $invoice): bool
    {
        return $user->canAccessAccounting();
    }

    public function delete(User $user, SupplierInvoice $invoice): bool
    {
        return $user->canAccessAccounting();
    }
}
