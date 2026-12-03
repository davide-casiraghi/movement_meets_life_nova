<?php

namespace App\Policies;

use App\Models\Scales\ScaleResult;
use App\Models\User;

/** The scales filled in for a patient: health data, like the evaluations (physiotherapists only). */
class ScaleResultPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function view(User $user, ScaleResult $record): bool
    {
        return $user->isPhysiotherapist();
    }

    public function create(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function update(User $user, ScaleResult $record): bool
    {
        return $user->isPhysiotherapist();
    }

    public function delete(User $user, ScaleResult $record): bool
    {
        return $user->isPhysiotherapist();
    }
}
