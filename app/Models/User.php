<?php

namespace App\Models;

use App\Models\UserProfile;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Spatie\ModelStatus\HasStatuses;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasName, HasAppAuthentication, HasAppAuthenticationRecovery
{
    use HasApiTokens;
    use InteractsWithAppAuthentication;
    use InteractsWithAppAuthenticationRecovery;
    use HasFactory;
    use HasRoles;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;
    use HasStatuses;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    // The users table has no name column: first and last name live in the profile (user_profiles).
    protected $fillable = [
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * The parameters used in the index view search filters.
     *
     * @var array
     */
    public const SEARCH_PARAMETERS = [
        'name',
        'surname',
        'email',
        'countryId',
        'userLevel',
        'team',
        'status'
    ];

    /**
     * The possible values the status can be.
     */
    public const STATUS = [
        'disabled' => 'disabled',
        'enabled' => 'enabled',
    ];

    /** Role required to open the physiotherapy panel and its health data. */
    public const PHYSIOTHERAPIST_ROLE = 'Fisioterapista';

    /**
     * Only the people of the practice enter the physiotherapy panel (/gestionale):
     * the owner and the active collaborators (health professionals and accountants).
     * Being an Admin of the website is not enough.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isPhysiotherapist() || $this->isAccountant();
    }

    /** First name: from Collaboratori (gestionale), else from the site profile. */
    public function firstName(): string
    {
        return (string) ($this->gestionaleMember?->first_name ?: $this->profile?->name);
    }

    /** Last name: from Collaboratori (gestionale), else from the site profile. */
    public function lastName(): string
    {
        return (string) ($this->gestionaleMember?->last_name ?: $this->profile?->surname);
    }

    /**
     * Saves first and last name in the site profile (created if missing) and, for the
     * members of the gestionale, in Collaboratori too, so the two never differ.
     */
    public function updateFullName(string $firstName, string $lastName): void
    {
        $firstName = trim($firstName);
        $lastName = trim($lastName);

        $profile = $this->profile ?? new UserProfile(['user_id' => $this->id]);
        $profile->name = $firstName;
        $profile->surname = $lastName;
        $profile->user_id = $this->id;
        $profile->save();

        $this->gestionaleMember?->forceFill(['first_name' => $firstName, 'last_name' => $lastName])->save();

        $this->unsetRelation('profile');
        $this->unsetRelation('gestionaleMember');
    }

    /**
     * Name shown by Filament. On this website the name lives in the user profile
     * (users.name is usually empty), so fall back to it and then to the email.
     */
    public function getFilamentName(): string
    {
        $memberName = $this->gestionaleMember?->fullName();

        if ($memberName) {
            return $memberName;
        }

        $profileName = trim(($this->profile?->name ?? '').' '.($this->profile?->surname ?? ''));

        return $profileName ?: ($this->name ?: $this->email);
    }

    /** Sistema TS credentials of the physiotherapist (Gestionale > Sistema TS). */
    public function tsSetting(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(TsSetting::class);
    }

    /** Profile, role and working hours in the practice (Impostazioni > Collaboratori). */
    public function gestionaleMember(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(GestionaleMember::class);
    }

    /**
     * Health professional of the practice: the owner ("Fisioterapista" role) or an
     * active administrator / collaborator. They can see the health data.
     */
    public function isPhysiotherapist(): bool
    {
        if ($this->hasRole(self::PHYSIOTHERAPIST_ROLE)) {
            return true;
        }

        $member = $this->gestionaleMember;

        return $member !== null && $member->hasAccess() && in_array($member->role, [GestionaleMember::ADMIN, GestionaleMember::COLLABORATOR], true);
    }

    /** Active accountant: Contabilità and the registry data of the patients, no health data. */
    public function isAccountant(): bool
    {
        $member = $this->gestionaleMember;

        return ! $this->hasRole(self::PHYSIOTHERAPIST_ROLE)
            && $member !== null && $member->hasAccess() && $member->role === GestionaleMember::ACCOUNTANT;
    }

    /** Contabilità: health professionals and accountants. */
    public function canAccessAccounting(): bool
    {
        return $this->isPhysiotherapist() || $this->isAccountant();
    }

    /** Owner or active administrator: Impostazioni, collaborators, Registro accessi. */
    public function canManageStudio(): bool
    {
        if ($this->hasRole(self::PHYSIOTHERAPIST_ROLE)) {
            return true;
        }

        $member = $this->gestionaleMember;

        return $member !== null && $member->hasAccess() && $member->role === GestionaleMember::ADMIN;
    }

    /** The health professionals of the practice (for the calendar, the diary, ...). */
    public function scopeHealthProfessionals(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where(fn ($q) => $q
            ->whereHas('roles', fn ($r) => $r->where('name', self::PHYSIOTHERAPIST_ROLE))
            ->orWhereHas('gestionaleMember', fn ($m) => $m
                ->where('active', true)
                ->whereNotNull('accepted_at')
                ->whereIn('role', [GestionaleMember::ADMIN, GestionaleMember::COLLABORATOR])));
    }

    /**
     * Returns the posts written by this user.
     */
    public function post()
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Returns the the user profile
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function profile()
    {
        return $this->hasOne(UserProfile::class);
    }

    /**
     * Return true if the user is an administrator
     *
     * @return bool
     */
    public function isAdmin(): bool
    {
        return $this->hasRole(['Super Admin', 'Admin']);
    }

    /**
     * Returns the events crated by this user.
     */
    public function events()
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Returns the events crated by this user.
     */
    public function organizers()
    {
        return $this->hasMany(Organizer::class);
    }

    /**
     * Returns the events crated by this user.
     */
    public function teachers()
    {
        return $this->hasMany(Teacher::class);
    }

    /**
     * Return true if the post is published
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->latestStatus('disabled', 'enabled') == 'enabled';
    }

    /**
     * Return the user level (Super Admin or Admin)
     *
     * @return string
     */
    public function getLevelAttribute(): string
    {
        if ($this->hasRole(['Super Admin'])) {
            return 'Super Admin';
        }
        if ($this->hasRole(['Admin'])) {
            return 'Admin';
        }

        return '';
    }

    /**
     * Get the admin teams
     * $user->teams
     *
     * @return \Illuminate\Support\Collection
     */
    public function getTeamsAttribute(): Collection
    {
        return $this->roles
            ->whereNotIn('name', ['Super Admin', 'Admin', 'Registered'])
            ->pluck('name');
    }

}
