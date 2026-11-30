<?php

namespace App\Policies;

use App\Models\FormTemplate;
use App\Models\User;

class FormTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function view(User $user, FormTemplate $template): bool
    {
        return $user->isPhysiotherapist();
    }

    public function create(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function update(User $user, FormTemplate $template): bool
    {
        return $user->isPhysiotherapist();
    }

    public function delete(User $user, FormTemplate $template): bool
    {
        return $user->isPhysiotherapist();
    }
}
