<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

/** The accounting of the practice: physiotherapists only. */
class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function create(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function update(User $user, Expense $expense): bool
    {
        return $user->isPhysiotherapist();
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $user->isPhysiotherapist();
    }
}
