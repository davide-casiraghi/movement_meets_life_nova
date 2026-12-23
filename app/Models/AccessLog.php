<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Append-only audit trail of the accesses to health data and of the logins.
 */
class AccessLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    public const EVENT_LABELS = [
        'login' => 'Accesso',
        'login_failed' => 'Accesso fallito',
        'logout' => 'Uscita',
        'viewed' => 'Visualizzato',
        'created' => 'Creato',
        'updated' => 'Modificato',
        'deleted' => 'Cestinato',
        'restored' => 'Ripristinato',
        'force_deleted' => 'Eliminato definitivamente',
        'two_factor_reset' => 'Due fattori azzerati',
        'form_generated' => 'Modulo generato',
        'proforma_sent' => 'Proforma inviato',
        'invoice_sent' => 'Fattura inviata',
        'accounting_export_requested' => 'Esportazione contabile richiesta',
        'accounting_export_downloaded' => 'Esportazione contabile scaricata',
        'consent_granted' => 'Consenso concesso',
        'consent_revoked' => 'Consenso revocato',
        'unpaid_sessions_viewed' => 'Sedute da saldare aperte',
        'whatsapp_reminder' => 'Reminder WhatsApp',
        'email_reminder' => 'Reminder via email',
        'appointment_reminder_sent' => 'Reminder automatico inviato',
        'directions_sent' => 'Info per raggiungere lo studio inviate',
        'appointments_printed' => 'Appuntamenti stampati',
        'evaluation_printed' => 'Valutazione stampata',
        'collaborator_invited' => 'Collaboratore invitato',
        'invitation_accepted' => 'Invito accettato',
        'collaborator_deactivated' => 'Collaboratore disattivato',
        'collaborator_reactivated' => 'Collaboratore riattivato',
        'online_booking' => 'Prenotazione online',
        'questionnaire_sent' => 'Questionario inviato',
        'questionnaire_opened' => 'Questionario aperto',
        'questionnaire_wrong_birth_date' => 'Questionario: data di nascita errata',
        'questionnaire_completed' => 'Questionario compilato',
    ];

    /** How long the audit trail is kept. */
    public const RETENTION_MONTHS = 24;

    protected $fillable = [
        'user_id',
        'event',
        'subject_type',
        'subject_id',
        'properties',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // A log entry can never be changed or removed by the application,
        // except by the scheduled pruning of entries older than the retention period.
        static::updating(fn () => throw new LogicException('Access logs are append-only.'));
        static::deleting(fn () => throw new LogicException('Access logs are append-only.'));
    }

    /**
     * Records an event for the current request.
     */
    public static function record(string $event, ?Model $subject = null, array $properties = [], ?int $userId = null): self
    {
        $request = request();

        return static::create([
            'user_id' => $userId ?? auth()->id(),
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 512) : null,
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subMonths(self::RETENTION_MONTHS));
    }
}
