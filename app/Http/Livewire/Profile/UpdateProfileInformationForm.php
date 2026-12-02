<?php

namespace App\Http\Livewire\Profile;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Jetstream\Http\Livewire\UpdateProfileInformationForm as BaseForm;

/**
 * Jetstream "Profile Information" with Nome and Cognome from the user profile
 * (the users table has no name column). Saved by App\Actions\Fortify\UpdateUserProfileInformation.
 */
class UpdateProfileInformationForm extends BaseForm
{
    public function mount()
    {
        /** @var User $user */
        $user = Auth::user();

        $this->state = [
            'email' => $user->email,
            'name' => $user->firstName(),
            'surname' => $user->lastName(),
        ];
    }
}
