<?php

namespace App\Models\Scales;

use App\Contracts\ContainsHealthData;
use App\Models\Concerns\LogsDataAccess;
use App\Models\Patient;
use App\Models\User;
use App\Scales\Scale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A scale of the "Scale di valutazione" filled in for a patient: one row of the table of
 * its scale, with a column for each answer. Health data: answers and observations are
 * encrypted; total and interpretation are computed from the answers, never stored.
 */
abstract class ScaleResult extends Model implements ContainsHealthData
{
    use LogsDataAccess;

    public const FILLED_BY_THERAPIST = 'therapist';

    public const FILLED_BY_PATIENT = 'patient';

    /** @return class-string<Scale> */
    abstract public static function scale(): string;

    public function getFillable(): array
    {
        return [...static::scale()::questionKeys(), 'patient_id', 'notes', 'filled_by', 'created_by', 'updated_by'];
    }

    public function getHidden(): array
    {
        return [...static::scale()::questionKeys(), 'notes'];
    }

    protected function casts(): array
    {
        return array_fill_keys([...static::scale()::questionKeys(), 'notes'], 'encrypted');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return array<string, ?string> question key => answer */
    public function answers(): array
    {
        return collect(static::scale()::questionKeys())->mapWithKeys(fn (string $key) => [$key => $this->getAttribute($key)])->all();
    }

    /** The result: the sum of the points, or the percentage (see Scale::percentOfAnswered()). */
    public function total(): int|float|null
    {
        return static::scale()::total($this->answers());
    }

    /** @return array<string, array{label: string, score: int|float|null}> see Scale::domains() */
    public function domainScores(): array
    {
        return static::scale()::domainScores($this->answers());
    }

    public function interpretation(): ?array
    {
        return static::scale()::interpretation($this->total(), $this->answers());
    }

    public function filledByPatient(): bool
    {
        return $this->filled_by === self::FILLED_BY_PATIENT;
    }

    public function title(): string
    {
        return static::scale()::name().($this->filledByPatient() ? ' (compilato dal paziente)' : '');
    }
}
