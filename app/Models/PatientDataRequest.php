<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * "Chiedi i dati al paziente": a link sent to the patient to fill in the data for the invoices.
 * The link is the only key, so only its hash is stored; it expires and it works once.
 */
class PatientDataRequest extends Model
{
    public const DAYS = 7;

    public const CHANNELS = ['email', 'whatsapp'];

    protected $fillable = ['patient_id', 'channel', 'expires_at', 'sent_by'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** New request with its link token (only the hash is stored): [request, token]. */
    public static function issue(Patient $patient, string $channel): array
    {
        $token = Str::random(64);

        $request = new self([
            'patient_id' => $patient->getKey(),
            'channel' => $channel,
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
            ->whereNull('completed_at')
            ->whereHas('patient')
            ->first();
    }

    public function url(string $token): string
    {
        return route('patient-data.show', ['token' => $token]);
    }
}
