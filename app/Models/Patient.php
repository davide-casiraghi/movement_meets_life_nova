<?php

namespace App\Models;

use App\Contracts\ContainsHealthData;
use App\Enums\PersonType;
use App\Enums\Sex;
use App\Models\Concerns\LogsDataAccess;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model implements ContainsHealthData
{
    use HasFactory;
    use LogsDataAccess;
    use SoftDeletes;

    protected $fillable = [
        'person_type',
        'first_name',
        'last_name',
        'nationality',
        'sex',
        'birth_date',
        'birth_city',
        'birth_province',
        'fiscal_code',
        'vat_number',
        'recipient_code',
        'notes',
        'email',
        'mobile',
        'phone',
        'pec',
        'contact_preference',
        'auto_reminders',
        'reminder_channel',
        'address_country',
        'address',
        'city',
        'province',
        'postal_code',
        'id_card_number',
        'health_card_number',
        'ts_transmission',
        'occupation',
        'current_complaint',
        'medical_history',
        'medications',
        'allergies',
        'clinical_notes',
        'privacy_notice_signed_at',
    ];

    /** Never serialize the encrypted fields by accident (JSON, logs, dumps). */
    protected $hidden = [
        'fiscal_code',
        'notes',
        'address',
        'id_card_number',
        'health_card_number',
        'occupation',
        'current_complaint',
        'medical_history',
        'medications',
        'allergies',
        'clinical_notes',
    ];

    protected function casts(): array
    {
        return [
            'person_type' => PersonType::class,
            'sex' => Sex::class,
            'contact_preference' => \App\Enums\ContactPreference::class,
            'birth_date' => 'date',
            'ts_transmission' => 'boolean',
            'auto_reminders' => 'boolean',
            'privacy_notice_signed_at' => 'datetime',
            'fiscal_code' => 'encrypted',
            'notes' => 'encrypted',
            'address' => 'encrypted',
            'id_card_number' => 'encrypted',
            'health_card_number' => 'encrypted',
            'occupation' => 'encrypted',
            'current_complaint' => 'encrypted',
            'medical_history' => 'encrypted',
            'medications' => 'encrypted',
            'allergies' => 'encrypted',
            'clinical_notes' => 'encrypted',
        ];
    }

    protected $attributes = [
        'person_type' => 'individual',
        'nationality' => 'IT',
        'address_country' => 'IT',
        'ts_transmission' => true,
    ];

    protected static function booted(): void
    {
        // Deleted for good: the rows of the attachments go with the patient (cascade), their
        // encrypted files on the disk must go too.
        static::forceDeleting(function (self $patient): void {
            $patient->attachments()->get()->each->delete();
            $patient->signedDocuments()->get()->each->delete();
        });
    }

    public function bodyCharts(): HasMany
    {
        return $this->hasMany(BodyChart::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(PatientEvaluation::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PatientAttachment::class);
    }

    public function treatmentNotes(): HasMany
    {
        return $this->hasMany(TreatmentNote::class);
    }

    public function sessionPackages(): HasMany
    {
        return $this->hasMany(SessionPackage::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** "Firma a distanza": documents sent to be signed through a link, newest first. */
    public function signatureRequests(): HasMany
    {
        return $this->hasMany(SignatureRequest::class)->latest()->latest('id');
    }

    /** Invoices and proformas: kept when the patient's data are erased (patient_id becomes null). */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Channels of the automatic reminders. */
    public const REMINDER_CHANNELS = ['email' => 'Email', 'whatsapp' => 'WhatsApp'];

    /** Under 18 (by the date of birth; unknown: not a minor). */
    public function isMinor(): bool
    {
        return $this->birth_date !== null && $this->birth_date->age < 18;
    }

    /** The reminders go to a legal representative: a minor, or a patient with a legal representative. */
    public function remindsRepresentative(): bool
    {
        return $this->isMinor() || $this->representatives()->exists();
    }

    /**
     * Who gets the reminders on that channel: the patient; for a minor or a patient with a legal
     * representative, the representative (parent, guardian, curator, support administrator,
     * other, in this order) with an email / a mobile. Null when nobody can.
     *
     * @return array{name: string, role: ?string, email: ?string, whatsapp: ?string, representative: bool}|null
     */
    public function reminderContact(string $channel = 'email'): ?array
    {
        $reaches = fn (?string $email, ?string $mobile) => $channel === 'whatsapp' ? self::whatsappNumberOf($mobile) !== null : filled($email);

        if (! $this->remindsRepresentative()) {
            return $reaches($this->email, $this->mobile)
                ? ['name' => (string) $this->first_name, 'role' => null, 'email' => $this->email ?: null, 'whatsapp' => $this->whatsappNumber(), 'representative' => false]
                : null;
        }

        $order = array_flip(array_column(\App\Enums\RepresentativeRole::cases(), 'value'));
        $representative = $this->representatives()->get()
            ->sortBy(fn (PatientRepresentative $person) => [$order[$person->role?->value] ?? 99, $person->id])
            ->first(fn (PatientRepresentative $person) => $reaches($person->email, $person->mobile));

        return $representative
            ? [
                'name' => (string) $representative->first_name,
                'role' => $representative->role ? mb_strtolower($representative->role->getLabel()) : 'rappresentante legale',
                'email' => $representative->email ?: null,
                'whatsapp' => self::whatsappNumberOf($representative->mobile),
                'representative' => true,
            ]
            : null;
    }

    /** Whether the automatic reminders can reach the patient (or the parent of a minor) on that channel. */
    public function canGetReminders(?string $channel = null): bool
    {
        $channel ??= $this->reminder_channel ?: 'email';

        return ($channel !== 'whatsapp' || \App\Services\Gestionale\WhatsAppCloud::configured($this->remindsRepresentative()))
            && $this->reminderContact($channel) !== null;
    }

    /** Whether the consent of that system type (ConsentType key) is in force. */
    public function hasConsent(string $key): bool
    {
        return $this->consents()->whereHas('type', fn ($query) => $query->where('key', $key))->get()
            ->contains(fn (PatientConsent $consent) => $consent->isGranted());
    }

    public function consents(): HasMany
    {
        return $this->hasMany(PatientConsent::class);
    }

    /** Documents of the Modulistica signed with the electronic signature, newest first. */
    public function signedDocuments(): HasMany
    {
        return $this->hasMany(SignedDocument::class)->latest('signed_at')->latest('id');
    }

    /** Etichette of the patient (Label, type "patient"). */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class)->withPivot('created_at');
    }

    public function representatives(): HasMany
    {
        return $this->hasMany(PatientRepresentative::class);
    }

    public function isCompany(): bool
    {
        return $this->person_type === PersonType::Company;
    }

    /** The mobile number for wa.me: digits only, Italian numbers without prefix get 39. Null without a valid mobile. */
    public function whatsappNumber(): ?string
    {
        return self::whatsappNumberOf($this->mobile);
    }

    /** A mobile number for wa.me: digits only, with the country code (+39 for an Italian mobile). */
    public static function whatsappNumberOf(?string $mobile): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $mobile);

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '3')) {
            $digits = '39'.$digits;
        }

        return strlen($digits) >= 8 ? $digits : null;
    }

    protected function fullName(): Attribute
    {
        // For a company, last_name holds the company name.
        return Attribute::get(fn () => trim("{$this->last_name} {$this->first_name}"));
    }
}
