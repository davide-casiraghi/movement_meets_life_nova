<?php

namespace App\Policies;

use App\Models\PatientEvaluation;
use App\Models\User;

/**
 * Health data: only physiotherapists, admins of the website included only if they have that role.
 */
class PatientEvaluationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function view(User $user, PatientEvaluation $record): bool
    {
        return $user->isPhysiotherapist();
    }

    public function create(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function update(User $user, PatientEvaluation $record): bool
    {
        return $user->isPhysiotherapist();
    }

    public function delete(User $user, PatientEvaluation $record): bool
    {
        return $user->isPhysiotherapist();
    }
}
