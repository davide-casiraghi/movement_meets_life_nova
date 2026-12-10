<?php

namespace App\Policies;

use App\Models\Exercise;
use App\Models\User;

/** Esercizi: the physiotherapists. */
class ExercisePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function view(User $user, Exercise $exercise): bool
    {
        return $user->isPhysiotherapist();
    }

    public function create(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function update(User $user, Exercise $exercise): bool
    {
        return $user->isPhysiotherapist();
    }

    public function delete(User $user, Exercise $exercise): bool
    {
        return $user->isPhysiotherapist();
    }
}
