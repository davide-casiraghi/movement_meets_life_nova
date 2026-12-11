<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A patient's consent of one type of the "Catalogo Consensi". It is in force
 * when given, not revoked afterwards and not expired.
 */
class PatientConsent extends Model
{
    protected $fillable = [
        'patient_id',
        'consent_type_id',
        'signed_document_id',
        'granted_at',
        'revoked_at',
        'expires_on',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
            'revoked_at' => 'datetime',
            'expires_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // "Promemoria appuntamenti": given (e.g. when signing) turns the automatic reminders on, if
        // the patient can get them on the channel; refused or revoked turns them off.
        static::saved(function (PatientConsent $consent): void {
            if ($consent->type?->key !== ConsentType::APPOINTMENT_REMINDERS || ! ($patient = $consent->patient)) {
                return;
            }

            $active = $consent->isGranted() && $patient->canGetReminders();
            if ($patient->auto_reminders !== $active) {
                $patient->update(['auto_reminders' => $active]);
            }
        });
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** The signed document in which the consent was given or refused, if any. */
    public function signedDocument(): BelongsTo
    {
        return $this->belongsTo(SignedDocument::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ConsentType::class, 'consent_type_id');
    }

    public function isGranted(): bool
    {
        return $this->granted_at !== null
            && $this->revoked_at === null
            && ($this->expires_on === null || $this->expires_on->endOfDay()->isFuture());
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }
}
