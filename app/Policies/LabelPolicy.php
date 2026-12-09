<?php

namespace App\Policies;

use App\Models\Label;
use App\Models\User;

/** Etichette: given to a patient a label can be health data, so only the physiotherapists. */
class LabelPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function create(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function update(User $user, Label $label): bool
    {
        return $user->isPhysiotherapist();
    }

    public function delete(User $user, Label $label): bool
    {
        return $user->isPhysiotherapist();
    }
}
