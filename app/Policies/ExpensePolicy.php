<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

/** The accounting of the practice: physiotherapists only. */
class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAccounting();
    }

    public function create(User $user): bool
    {
        return $user->canAccessAccounting();
    }

    public function update(User $user, Expense $expense): bool
    {
        return $user->canAccessAccounting();
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $user->canAccessAccounting();
    }
}
