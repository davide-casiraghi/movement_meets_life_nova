<?php

namespace App\Policies;

use App\Models\RsaFacility;
use App\Models\User;

/** Clienti › Anagrafica RSA: billing data, like the accounting (physiotherapists only). */
class RsaFacilityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAccounting();
    }

    public function create(User $user): bool
    {
        return $user->canAccessAccounting();
    }

    public function update(User $user, RsaFacility $facility): bool
    {
        return $user->canAccessAccounting();
    }

    public function delete(User $user, RsaFacility $facility): bool
    {
        return $user->canAccessAccounting();
    }
}
