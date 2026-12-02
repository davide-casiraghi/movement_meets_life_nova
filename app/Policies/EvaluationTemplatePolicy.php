<?php

namespace App\Policies;

use App\Models\EvaluationTemplate;
use App\Models\User;

class EvaluationTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function view(User $user, EvaluationTemplate $template): bool
    {
        return $user->isPhysiotherapist();
    }

    public function create(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function update(User $user, EvaluationTemplate $template): bool
    {
        return $user->isPhysiotherapist();
    }

    public function delete(User $user, EvaluationTemplate $template): bool
    {
        return $user->isPhysiotherapist() && ! $template->isStandard();
    }
}
