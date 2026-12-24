<?php

namespace App\Policies;

use App\Models\RsaDay;
use App\Models\User;

/** Calendario › Giornate RSA: like the accounting (physiotherapists only). A billed day is not changed. */
class RsaDayPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAccounting();
    }

    public function create(User $user): bool
    {
        return $user->canAccessAccounting();
    }

    public function update(User $user, RsaDay $day): bool
    {
        return $user->canAccessAccounting() && ! $day->isInvoiced();
    }

    public function delete(User $user, RsaDay $day): bool
    {
        return $user->canAccessAccounting() && ! $day->isInvoiced();
    }
}
