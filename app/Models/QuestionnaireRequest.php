<?php

namespace App\Models;

use App\Models\Scales\ScaleResult;
use App\Scales\Scale;
use App\Scales\Scales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A questionnaire sent to a patient ("Invia questionario" of the patient page): a link to
 * fill in a sheet of the Scale di valutazione without logging in. The link is the only key,
 * so only its hash is stored, it expires and it works once. (The date of birth is no longer
 * asked: failed_attempts and MAX_ATTEMPTS stay for the links sent before.)
 */
class QuestionnaireRequest extends Model
{
    public const DAYS = 7;

    public const MAX_ATTEMPTS = 5;

    public const CHANNELS = ['email', 'whatsapp'];

    protected $fillable = ['patient_id', 'scale_key', 'channel', 'expires_at', 'sent_by'];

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

    /** @return class-string<Scale>|null the scale to fill in (app/Scales) */
    public function scale(): ?string
    {
        return Scales::find($this->scale_key);
    }

    /** The scale filled in by the patient, once completed. */
    public function result(): ?ScaleResult
    {
        return $this->result_id && ($scale = $this->scale()) ? $scale::model()::find($this->result_id) : null;
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /** New request with its link token (only the hash is stored): [request, token]. */
    public static function issue(Patient $patient, string $scaleKey, string $channel): array
    {
        $token = Str::random(64);

        $request = new self([
            'patient_id' => $patient->getKey(),
            'scale_key' => $scaleKey,
            'channel' => $channel,
            'expires_at' => now()->addDays(self::DAYS),
            'sent_by' => auth()->id(),
        ]);
        $request->token_hash = hash('sha256', $token);
        $request->save();

        return [$request, $token];
    }

    /** The request of a link, while it can still be used (and its scale still exists). */
    public static function findByToken(string $token): ?self
    {
        $request = static::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->whereNull('completed_at')
            ->where('failed_attempts', '<', self::MAX_ATTEMPTS)
            ->whereHas('patient')
            ->first();

        return $request?->scale() ? $request : null;
    }

    public function url(string $token): string
    {
        return route('questionnaire.show', ['token' => $token]);
    }
}
