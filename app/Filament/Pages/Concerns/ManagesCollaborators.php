<?php

namespace App\Filament\Pages\Concerns;

use App\Mail\CollaboratorInvitationMail;
use App\Models\AccessLog;
use App\Models\GestionaleMember;
use App\Models\User;
use App\Support\Gestionale\Studio;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Impostazioni > Collaboratori: list, invitation, profile, deactivation and
 * working hours of the people of the practice. Only for the owner and the
 * administrators (the page itself checks canManageStudio()).
 */
trait ManagesCollaborators
{
    /** "list", "fees" or "hours". */
    public string $teamTab = 'list';

    /** "active" or "inactive", in the list. */
    public string $teamStatus = 'active';

    public const TEAM_TABS = ['list' => 'Elenco', 'fees' => 'Compensi', 'hours' => 'Orario Lavorativo'];

    /** @return Collection<int, GestionaleMember> */
    public function members(?bool $active = null): Collection
    {
        GestionaleMember::ensureOwners();

        return GestionaleMember::query()
            ->with('user')
            ->when($active !== null, fn ($q) => $q->where('active', $active))
            ->get()
            ->sortBy(fn (GestionaleMember $m) => [$m->isOwner() ? 0 : 1, mb_strtolower($m->displayName())])
            ->values();
    }

    /** "1 dic 2026, 09:14": last login of each user of the list. */
    public function lastLogins(Collection $members): array
    {
        $tz = config('gestionale.timezone');

        return AccessLog::query()
            ->where('event', 'login')
            ->whereIn('user_id', $members->pluck('user_id'))
            ->selectRaw('user_id, max(created_at) as last_at')
            ->groupBy('user_id')
            ->pluck('last_at', 'user_id')
            ->map(fn ($at) => \Carbon\CarbonImmutable::parse($at, 'UTC')->setTimezone($tz)->locale('it')->translatedFormat('j M Y, H:i'))
            ->all();
    }

    private function member(mixed $id): GestionaleMember
    {
        $member = GestionaleMember::with('user')->findOrFail($id);

        // Only the owner changes the owner.
        abort_if($member->isOwner() && ! auth()->user()->hasRole(User::PHYSIOTHERAPIST_ROLE), 403);

        return $member;
    }

    private function profileFields(bool $owner, bool $canChangeRole): array
    {
        return [
            Grid::make(2)->schema([
                TextInput::make('first_name')->label('Nome')->placeholder('Nome')->required()->maxLength(255),
                TextInput::make('last_name')->label('Cognome')->placeholder('Cognome')->required()->maxLength(255),
            ]),
            TextInput::make('mobile')
                ->label($owner ? 'Cellulare' : new \Illuminate\Support\HtmlString('Cellulare <span class="gest-optional">(opzionale)</span>'))
                ->placeholder('+39 333 1234567')
                ->tel()
                ->required($owner)
                ->maxLength(30),
            ColorPicker::make('color')
                ->label('Colore Avatar')
                ->required()
                ->regex('/^#[0-9A-Fa-f]{6}$/')
                ->helperText('Usato anche per gli appuntamenti nel calendario.'),
            Select::make('role')
                ->label('Ruolo Collaboratore')
                ->options(collect(GestionaleMember::INVITABLE_ROLES)->mapWithKeys(fn (string $r) => [$r => GestionaleMember::ROLES[$r]])->all())
                ->placeholder('Seleziona ruolo')
                ->native()
                ->required()
                ->helperText(fn (?string $state) => match ($state) {
                    GestionaleMember::ADMIN => 'Professionista sanitario: vede tutti i dati dei pazienti e gestisce impostazioni e collaboratori.',
                    GestionaleMember::COLLABORATOR => 'Professionista sanitario: vede tutti i dati dei pazienti.',
                    GestionaleMember::ACCOUNTANT => 'Contabilità e dati anagrafici e fiscali dei pazienti; niente valutazioni, diario o body chart.',
                    default => null,
                })
                ->live()
                ->visible($canChangeRole),
        ];
    }

    public function inviteCollaboratorAction(): Action
    {
        return Action::make('inviteCollaborator')
            ->label('Aggiungi')
            ->icon(Heroicon::UserPlus)
            ->modalHeading('Aggiungi collaboratore')
            ->modalDescription('Compila il profilo: riceverà un invito via email per accedere al gestionale.')
            ->modalWidth('lg')
            ->modalSubmitActionLabel('Invia invito')
            ->modalCancelActionLabel('Annulla')
            ->fillForm(fn () => ['color' => GestionaleMember::COLORS[array_rand(GestionaleMember::COLORS)]])
            ->schema([
                TextInput::make('email')
                    ->label('Email collaboratore')
                    ->placeholder('Email collaboratore')
                    ->helperText("A questo indirizzo verrà inviato l'invito per accedere.")
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                        $user = User::query()->where('email', mb_strtolower(trim((string) $value)))->first();

                        if ($user && ($user->hasRole(User::PHYSIOTHERAPIST_ROLE) || $user->gestionaleMember()->exists())) {
                            $fail('Questa persona fa già parte dello studio.');
                        }
                    }),
                ...$this->profileFields(owner: false, canChangeRole: true),
            ])
            ->action(function (array $data): void {
                $email = mb_strtolower(trim($data['email']));
                $user = User::query()->where('email', $email)->first();
                $newAccount = $user === null;
                $user ??= tap(new User, fn (User $new) => $new->forceFill(['email' => $email, 'password' => Hash::make(Str::random(48))])->save());

                $member = GestionaleMember::create([
                    'user_id' => $user->id,
                    'role' => $data['role'],
                    'first_name' => trim($data['first_name']),
                    'last_name' => trim($data['last_name']),
                    'mobile' => $data['mobile'] ?: null,
                    'color' => $data['color'],
                    'new_account' => $newAccount,
                ]);

                AccessLog::record('collaborator_invited', $member, ['email' => $email]);
                $this->sendInvitation($member);
            });
    }

    private function sendInvitation(GestionaleMember $member): void
    {
        $token = $member->issueInvitation();

        try {
            Mail::to($member->user->email)->send(new CollaboratorInvitationMail(
                firstName: (string) $member->first_name,
                inviter: auth()->user()->getFilamentName(),
                studio: (string) (Studio::isCompany() ? Studio::get('company_name') : Studio::config()['name']),
                role: $member->roleLabel(),
                url: $member->invitationUrl($token),
                days: GestionaleMember::INVITATION_DAYS,
            ));
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title("Invito creato, ma l'email non è partita")->body('Controlla la configurazione email e usa "Rimanda invito".')->danger()->send();

            return;
        }

        Notification::make()->title('Invito inviato a '.$member->user->email)->success()->send();
    }

    public function editMemberAction(): Action
    {
        return Action::make('editMember')
            ->modalHeading(fn (array $arguments) => $this->member($arguments['id'] ?? null)->isOwner() ? 'Modifica Profilo Proprietario' : 'Modifica collaboratore')
            ->modalWidth('md')
            ->modalSubmitActionLabel('Salva modifiche')
            ->modalCancelActionLabel('Annulla')
            ->fillForm(function (array $arguments): array {
                $member = $this->member($arguments['id'] ?? null);

                return [
                    'email' => $member->user->email,
                    'first_name' => $member->first_name,
                    'last_name' => $member->last_name,
                    'mobile' => $member->mobile,
                    'color' => $member->color,
                    'role' => $member->isOwner() ? null : $member->role,
                ];
            })
            ->schema(function (array $arguments): array {
                $member = $this->member($arguments['id'] ?? null);

                return [
                    View::make('filament.gestionale.member-card')->viewData(['member' => $member]),
                    TextInput::make('email')->label('Email')->disabled()->dehydrated(false),
                    ...$this->profileFields(
                        owner: $member->isOwner(),
                        canChangeRole: ! $member->isOwner() && $member->user_id !== auth()->id(),
                    ),
                ];
            })
            ->extraModalFooterActions(function (Action $action): array {
                $member = $this->member($action->getArguments()['id'] ?? null);

                if ($member->isOwner() || $member->user_id === auth()->id()) {
                    return [];
                }

                return array_values(array_filter([
                    $member->isPending() && $member->active ? Action::make('resendInvitation')
                        ->label('Rimanda invito')
                        ->color('gray')
                        ->cancelParentActions()
                        ->action(fn () => $this->sendInvitation($member)) : null,
                    Action::make('toggleActive')
                        ->label($member->active ? 'Disattiva' : 'Riattiva')
                        ->color($member->active ? 'danger' : 'success')
                        ->requiresConfirmation()
                        ->modalHeading($member->active ? 'Disattivare '.$member->displayName().'?' : 'Riattivare '.$member->displayName().'?')
                        ->modalDescription($member->active
                            ? 'Non potrà più accedere al gestionale. I suoi appuntamenti e i dati che ha inserito restano.'
                            : 'Potrà di nuovo accedere al gestionale.')
                        ->modalSubmitActionLabel($member->active ? 'Disattiva' : 'Riattiva')
                        ->cancelParentActions()
                        ->action(fn () => $this->setMemberActive($member, ! $member->active)),
                ]));
            })
            ->action(function (array $data, array $arguments): void {
                $member = $this->member($arguments['id'] ?? null);

                $member->fill([
                    'first_name' => trim($data['first_name']),
                    'last_name' => trim($data['last_name']),
                    'mobile' => $data['mobile'] ?: null,
                    'color' => $data['color'],
                ]);

                if (! $member->isOwner() && $member->user_id !== auth()->id() && in_array($data['role'] ?? null, GestionaleMember::INVITABLE_ROLES, true)) {
                    $member->role = $data['role'];
                }

                $member->save();

                Notification::make()->title('Profilo salvato')->success()->send();
            });
    }

    private function setMemberActive(GestionaleMember $member, bool $active): void
    {
        abort_if($member->isOwner() || $member->user_id === auth()->id(), 403);

        $member->forceFill(['active' => $active] + ($active ? [] : ['invite_token_hash' => null, 'invite_expires_at' => null]))->save();
        AccessLog::record($active ? 'collaborator_reactivated' : 'collaborator_deactivated', $member, ['email' => $member->user->email]);

        Notification::make()->title($member->displayName().($active ? ' riattivato' : ' disattivato'))->success()->send();
    }

    // Orario Lavorativo

    /**
     * Health professionals for the "Orario Lavorativo" board.
     *
     * @return list<array<string, mixed>>
     */
    public function professionalsBoard(): array
    {
        return $this->members()
            ->filter(fn (GestionaleMember $m) => in_array($m->role, GestionaleMember::HEALTH_ROLES, true))
            ->map(fn (GestionaleMember $m) => [
                'id' => $m->id,
                'name' => $m->displayName(),
                'email' => $m->user->email,
                'color' => $m->color,
                'active' => $m->active,
                'hours' => $m->workingHours(),
            ])
            ->values()
            ->all();
    }

    /**
     * Saves the week of a professional: ISO weekday => list of ["09:00", "13:00"].
     * Returns the error to show in the editor, or null when saved.
     */
    public function saveWorkingHours(int $memberId, mixed $days): ?string
    {
        try {
            $this->storeWorkingHours($memberId, $days);
        } catch (ValidationException $e) {
            return collect($e->errors())->flatten()->first();
        }

        return null;
    }

    private function storeWorkingHours(int $memberId, mixed $days): void
    {
        $member = $this->member($memberId);
        abort_unless(in_array($member->role, GestionaleMember::HEALTH_ROLES, true), 403);

        $clean = [];

        foreach (range(1, 7) as $day) {
            $ranges = collect(is_array($days) ? ($days[$day] ?? $days[(string) $day] ?? []) : [])
                ->map(fn ($r) => [is_array($r) ? ($r[0] ?? null) : null, is_array($r) ? ($r[1] ?? null) : null])
                ->values();

            if ($ranges->count() > 6) {
                throw ValidationException::withMessages(['hours' => 'Al massimo 6 fasce per giorno.']);
            }

            foreach ($ranges as [$from, $to]) {
                if (! self::isQuarter($from) || ! self::isQuarter($to) || $from >= $to) {
                    throw ValidationException::withMessages(['hours' => 'Controlla le fasce: ogni fascia deve finire dopo l\'inizio, a passi di 15 minuti.']);
                }
            }

            $sorted = $ranges->sortBy(fn ($r) => $r[0])->values();

            foreach ($sorted as $i => $range) {
                if ($i > 0 && $range[0] < $sorted[$i - 1][1]) {
                    throw ValidationException::withMessages(['hours' => 'Le fasce dello stesso giorno non possono sovrapporsi.']);
                }
            }

            $clean[$day] = $sorted->all();
        }

        $member->working_hours = $clean;
        $member->save();

        Notification::make()->title('Orario lavorativo salvato')->success()->send();
    }

    /** "09:15", "24:00" */
    private static function isQuarter(mixed $time): bool
    {
        return is_string($time)
            && preg_match('/^(\d{2}):(00|15|30|45)$/', $time, $m) === 1
            && ((int) $m[1] < 24 || $time === '24:00');
    }
}
