<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A person of the practice (Impostazioni > Collaboratori).
 *
 * Roles: the owner (who has the "Fisioterapista" role), administrators and
 * collaborators (health professionals: they see all the patient data) and
 * accountants (Contabilità and the registry and tax data of the patients, never
 * evaluations, diary or body chart). Invited people get access once they accept
 * the invitation, and lose it when deactivated.
 */
class GestionaleMember extends Model
{
    public const OWNER = 'owner';

    public const ADMIN = 'admin';

    public const COLLABORATOR = 'collaborator';

    public const ACCOUNTANT = 'accountant';

    public const ROLES = [
        self::OWNER => 'Proprietario',
        self::ADMIN => 'Amministratore',
        self::COLLABORATOR => 'Collaboratore',
        self::ACCOUNTANT => 'Contabile',
    ];

    /** Roles that can be given with an invitation. */
    public const INVITABLE_ROLES = [self::ADMIN, self::COLLABORATOR, self::ACCOUNTANT];

    /** Health professionals: they see the health data and have working hours. */
    public const HEALTH_ROLES = [self::OWNER, self::ADMIN, self::COLLABORATOR];

    public const INVITATION_DAYS = 7;

    public const COLORS = ['#4CAF50', '#00897B', '#1E88E5', '#5E35B1', '#D81B60', '#F4511E', '#FB8C00', '#6D4C41', '#546E7A'];

    protected $guarded = ['id'];

    protected $hidden = ['invite_token_hash'];

    protected function casts(): array
    {
        return [
            'working_hours' => 'array',
            'active' => 'boolean',
            'new_account' => 'boolean',
            'invite_expires_at' => 'datetime',
            'invited_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeHealth(Builder $query): void
    {
        $query->whereIn('role', self::HEALTH_ROLES);
    }

    public function isOwner(): bool
    {
        return $this->role === self::OWNER;
    }

    public function isPending(): bool
    {
        return ! $this->isOwner() && $this->accepted_at === null;
    }

    /** Active and, if invited, with the invitation accepted. */
    public function hasAccess(): bool
    {
        return $this->active && ! $this->isPending();
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function displayName(): string
    {
        return $this->fullName() ?: (string) $this->user?->email;
    }

    /** "DA" from "Davide Casiraghi", or from the email. */
    public function initials(): string
    {
        $source = $this->fullName() ?: (string) $this->user?->email;
        $words = preg_split('/[\s._@-]+/', $source, -1, PREG_SPLIT_NO_EMPTY);

        $initials = count($words) > 1 && $this->fullName() !== ''
            ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1)
            : mb_substr($words[0] ?? '?', 0, 2);

        return mb_strtoupper($initials);
    }

    /**
     * Working hours: ISO weekday => list of [from, to] ("09:00").
     * Never set: the practice hours of config/gestionale.php.
     *
     * @return array<int, list<array{0: string, 1: string}>>
     */
    public function workingHours(): array
    {
        $hours = $this->working_hours ?? config('gestionale.working_hours');

        return collect(range(1, 7))->mapWithKeys(fn (int $day) => [$day => array_values($hours[$day] ?? $hours[(string) $day] ?? [])])->all();
    }

    /** Working hours of a user (the practice hours if they have none). */
    public static function workingHoursFor(int $userId): array
    {
        $member = static::query()->where('user_id', $userId)->first();

        return $member ? $member->workingHours() : (new static)->workingHours();
    }

    /** Creates the row of every owner ("Fisioterapista" role) that has none. */
    public static function ensureOwners(): void
    {
        User::role(User::PHYSIOTHERAPIST_ROLE)->whereDoesntHave('gestionaleMember')->with('profile')->get()
            ->each(fn (User $user) => static::create([
                'user_id' => $user->id,
                'role' => self::OWNER,
                'first_name' => $user->profile?->name,
                'last_name' => $user->profile?->surname,
                'color' => self::COLORS[0],
                'accepted_at' => now(),
            ]));
    }

    /** New invitation link token (only its hash is stored). */
    public function issueInvitation(): string
    {
        $token = Str::random(64);

        $this->forceFill([
            'invite_token_hash' => hash('sha256', $token),
            'invite_expires_at' => now()->addDays(self::INVITATION_DAYS),
            'invited_at' => now(),
            'invited_by' => auth()->id(),
        ])->save();

        return $token;
    }

    public static function findByInvitation(string $token): ?self
    {
        return static::query()
            ->where('invite_token_hash', hash('sha256', $token))
            ->where('invite_expires_at', '>', now())
            ->where('active', true)
            ->whereNull('accepted_at')
            ->first();
    }

    public function invitationUrl(string $token): string
    {
        return route('filament.gestionale.invitation', ['token' => $token]);
    }
}
