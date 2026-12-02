<?php

namespace App\Http\Controllers\Gestionale;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\GestionaleMember;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * The link of the invitation email: the collaborator confirms Nome and Cognome
 * (required), a new account chooses its password, an existing account (e.g. of
 * the website) just accepts. Then they log in to the
 * panel, where the two-factor authentication must be set up.
 */
class CollaboratorInvitationController extends Controller
{
    public function show(string $token): View
    {
        $member = GestionaleMember::findByInvitation($token);

        return view('gestionale.invitation', [
            'member' => $member,
            'token' => $token,
            'accepted' => false,
            'loginUrl' => Filament::getPanel('gestionale')->getLoginUrl(),
        ]);
    }

    public function accept(Request $request, string $token): View|RedirectResponse
    {
        $member = GestionaleMember::findByInvitation($token);

        if (! $member) {
            return redirect()->route('filament.gestionale.invitation', ['token' => $token]);
        }

        $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
        ], [], ['first_name' => 'nome', 'last_name' => 'cognome']);

        if ($member->new_account) {
            $request->validate([
                'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()],
            ], [], ['password' => 'password']);

            $member->user->forceFill(['password' => Hash::make($request->input('password')), 'email_verified_at' => now()])->save();
        }

        $member->forceFill(['accepted_at' => now(), 'invite_token_hash' => null, 'invite_expires_at' => null])->save();
        // Nome and Cognome, as confirmed by the collaborator: Collaboratori and the user profile.
        $member->user->updateFullName($request->input('first_name'), $request->input('last_name'));
        AccessLog::record('invitation_accepted', $member, ['email' => $member->user->email], $member->user_id);

        return view('gestionale.invitation', [
            'member' => $member,
            'token' => null,
            'accepted' => true,
            'loginUrl' => Filament::getPanel('gestionale')->getLoginUrl(),
        ]);
    }
}
