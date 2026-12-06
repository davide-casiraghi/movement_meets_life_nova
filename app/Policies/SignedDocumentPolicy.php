<?php

namespace App\Policies;

use App\Models\SignedDocument;
use App\Models\User;

/**
 * Health data: only physiotherapists. A signed document is evidence of the consents:
 * it cannot be changed or deleted (it goes only with the patient deleted for good).
 */
class SignedDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function view(User $user, SignedDocument $record): bool
    {
        return $user->isPhysiotherapist();
    }

    public function create(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function update(User $user, SignedDocument $record): bool
    {
        return false;
    }

    public function delete(User $user, SignedDocument $record): bool
    {
        return false;
    }
}
