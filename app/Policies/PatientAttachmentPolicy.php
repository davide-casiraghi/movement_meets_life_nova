<?php

namespace App\Policies;

use App\Models\PatientAttachment;
use App\Models\User;

/**
 * Health data: only physiotherapists, admins of the website included only if they have that role.
 */
class PatientAttachmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function view(User $user, PatientAttachment $record): bool
    {
        return $user->isPhysiotherapist();
    }

    public function create(User $user): bool
    {
        return $user->isPhysiotherapist();
    }

    public function delete(User $user, PatientAttachment $record): bool
    {
        return $user->isPhysiotherapist();
    }
}
