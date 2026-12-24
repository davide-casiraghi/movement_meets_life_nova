<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A day worked at an RSA (Calendario › Giornate RSA): date, hours and a note, never patients.
 * Billed when linked to an invoice ("Fattura il mese"); then it can no longer be changed.
 */
class RsaDay extends Model
{
    /** duration => label */
    public const DURATIONS = ['hours' => 'Ore', 'full_day' => 'Giornata intera', 'half_day' => 'Mezza giornata'];

    protected $fillable = ['rsa_facility_id', 'date', 'duration', 'starts_at', 'ends_at', 'hours', 'note', 'invoice_id'];

    protected $attributes = ['duration' => 'hours'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'hours' => 'decimal:2',
        ];
    }

    /** Times as "H:i:s" on every database. */
    protected function startsAt(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::set(fn (?string $value) => filled($value) ? Carbon::parse($value)->format('H:i:s') : null);
    }

    protected function endsAt(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::set(fn (?string $value) => filled($value) ? Carbon::parse($value)->format('H:i:s') : null);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(RsaFacility::class, 'rsa_facility_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function isInvoiced(): bool
    {
        return $this->invoice_id !== null;
    }

    public function scopeInMonth(Builder $query, int $year, int $month): Builder
    {
        $start = Carbon::create($year, $month);

        return $query->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
    }

    /** Hours between two "H:i" times (0 when missing or not after). */
    public static function hoursBetween(?string $start, ?string $end): float
    {
        if (blank($start) || blank($end)) {
            return 0;
        }

        $minutes = Carbon::parse($start)->diffInMinutes(Carbon::parse($end), false);

        return $minutes > 0 ? round($minutes / 60, 2) : 0;
    }

    /** "09:00-13:00", or the duration ("Giornata intera"). */
    public function timeLabel(): string
    {
        $times = $this->starts_at && $this->ends_at ? substr($this->starts_at, 0, 5).'-'.substr($this->ends_at, 0, 5) : null;

        return match ($this->duration) {
            'hours' => (string) $times,
            default => self::DURATIONS[$this->duration].($times ? " ({$times})" : ''),
        };
    }

    public function amount(): float
    {
        return round((float) $this->hours * (float) $this->facility?->hourly_rate, 2);
    }

    public static function hoursText(mixed $hours): string
    {
        return rtrim(rtrim(number_format((float) $hours, 2, ',', ''), '0'), ',');
    }
}
