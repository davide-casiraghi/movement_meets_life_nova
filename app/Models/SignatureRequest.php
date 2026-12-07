<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * "Firma a distanza": forms of the Modulistica sent to the patient (or a legal representative)
 * to be read and signed on a public page, without logging in. Like the questionnaires: the link
 * is the only key, so only its hash is stored, it expires after DAYS days, it works once and it
 * asks first for the patient's date of birth (MAX_ATTEMPTS mistakes and it stops working).
 */
class SignatureRequest extends Model
{
    public const DAYS = 7;

    public const MAX_ATTEMPTS = 5;

    public const CHANNELS = ['email' => 'Email', 'whatsapp' => 'WhatsApp'];

    protected $fillable = ['patient_id', 'signer', 'forms', 'channel', 'recipient', 'expires_at', 'sent_by'];

    protected $hidden = ['token_hash', 'recipient'];

    protected function casts(): array
    {
        return [
            'forms' => 'array',
            'recipient' => 'encrypted',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'failed_attempts' => 'integer',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function signedDocument(): BelongsTo
    {
        return $this->belongsTo(SignedDocument::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /** New request with its link token (only the hash is stored): [request, token]. */
    public static function issue(Patient $patient, array $forms, string $signer, string $channel, string $recipient): array
    {
        $token = Str::random(64);

        $request = new self([
            'patient_id' => $patient->getKey(),
            'signer' => $signer,
            'forms' => array_values($forms),
            'channel' => $channel,
            'recipient' => $recipient,
            'expires_at' => now()->addDays(self::DAYS),
            'sent_by' => auth()->id(),
        ]);
        $request->token_hash = hash('sha256', $token);
        $request->save();

        return [$request, $token];
    }

    /** The request of a link, while it can still be used. */
    public static function findByToken(string $token): ?self
    {
        return static::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->whereNull('signed_document_id')
            ->whereNull('cancelled_at')
            ->where('failed_attempts', '<', self::MAX_ATTEMPTS)
            ->whereHas('patient')
            ->first();
    }

    /** Waiting to be signed: not signed, not cancelled, not expired, not blocked. */
    public function isPending(): bool
    {
        return $this->signed_document_id === null
            && $this->cancelled_at === null
            && $this->expires_at->isFuture()
            && $this->failed_attempts < self::MAX_ATTEMPTS;
    }

    /** "Consenso informato, GDPR - ..." */
    public function title(): string
    {
        return collect($this->forms)->pluck('name')->join(', ');
    }

    public function url(string $token): string
    {
        return route('signature.show', ['token' => $token]);
    }
}
