<?php

namespace App\Policies;

use App\Models\TreatmentNote;
use App\Models\User;

/**
 * Health data: only physiotherapists, admins of the website included only if they have that role.
 */
class TreatmentNotePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function view(User $user, TreatmentNote $record): bool
    {
        return $user->isPhysiotherapist();
    }

    public function create(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function update(User $user, TreatmentNote $record): bool
    {
        return $user->isPhysiotherapist();
    }

    public function delete(User $user, TreatmentNote $record): bool
    {
        return $user->isPhysiotherapist();
    }
}
