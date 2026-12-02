<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A questionnaire sent to a patient ("Invia questionario" of the patient page): a link to
 * fill in a sheet of the Libreria standard without logging in. The link is the only key,
 * so only its hash is stored, it expires, it works once, and it asks for the patient's
 * date of birth first (MAX_ATTEMPTS mistakes and it stops working).
 */
class QuestionnaireRequest extends Model
{
    public const DAYS = 7;

    public const MAX_ATTEMPTS = 5;

    public const CHANNELS = ['email', 'whatsapp'];

    protected $fillable = ['patient_id', 'sheet_key', 'channel', 'expires_at', 'sent_by'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'completed_at' => 'datetime',
            'failed_attempts' => 'integer',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(PatientEvaluation::class, 'patient_evaluation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /** New request with its link token (only the hash is stored): [request, token]. */
    public static function issue(Patient $patient, string $sheetKey, string $channel): array
    {
        $token = Str::random(64);

        $request = new self([
            'patient_id' => $patient->getKey(),
            'sheet_key' => $sheetKey,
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
            ->where('failed_attempts', '<', self::MAX_ATTEMPTS)
            ->whereHas('patient')
            ->first();
    }

    public function url(string $token): string
    {
        return route('questionnaire.show', ['token' => $token]);
    }
}
