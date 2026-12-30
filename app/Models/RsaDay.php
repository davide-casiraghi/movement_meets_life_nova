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

    protected $fillable = ['rsa_facility_id', 'date', 'duration', 'starts_at', 'ends_at', 'break_minutes', 'hours', 'note', 'bill_next_month', 'invoice_id'];

    protected $attributes = ['duration' => 'hours', 'break_minutes' => 0, 'bill_next_month' => false];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'hours' => 'decimal:2',
            'break_minutes' => 'integer',
            'bill_next_month' => 'boolean',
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

        // Before the next month, not "until the last day": SQLite keeps the date with its time.
        return $query->where('date', '>=', $start->toDateString())->where('date', '<', $start->copy()->addMonth()->toDateString());
    }

    /** The days billed with a month: its own, less the ones put off, plus the ones put off from the month before. */
    public function scopeBilledWithMonth(Builder $query, int $year, int $month): Builder
    {
        $previous = Carbon::create($year, $month)->subMonth();

        return $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $q) => $q->inMonth($year, $month)->where('bill_next_month', false))
            ->orWhere(fn (Builder $q) => $q->inMonth($previous->year, $previous->month)->where('bill_next_month', true)));
    }

    /** The first day of the month it is billed with: its own, or the following one ("Fattura il mese seguente"). */
    public function billingMonth(): Carbon
    {
        $month = Carbon::create($this->date->year, $this->date->month);

        return $this->bill_next_month ? $month->addMonth() : $month;
    }

    /** Hours between two "H:i" times, less the break (0 when missing or not after). */
    public static function hoursBetween(?string $start, ?string $end, int $breakMinutes = 0): float
    {
        if (blank($start) || blank($end)) {
            return 0;
        }

        $minutes = Carbon::parse($start)->diffInMinutes(Carbon::parse($end), false) - max(0, $breakMinutes);

        return $minutes > 0 ? round($minutes / 60, 2) : 0;
    }

    /** The times of the day, every 15 minutes: "06:00" … "22:00". */
    public static function timeOptions(): array
    {
        $times = [];
        for ($minutes = 6 * 60; $minutes <= 22 * 60; $minutes += 15) {
            $time = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
            $times[$time] = $time;
        }

        return $times;
    }

    /** The breaks, every 15 minutes up to 3 hours: 0 => "Nessuna", 60 => "1 h"… */
    public static function breakOptions(): array
    {
        $options = [0 => 'Nessuna'];
        for ($minutes = 15; $minutes <= 180; $minutes += 15) {
            $options[$minutes] = self::breakText($minutes);
        }

        return $options;
    }

    /** "1 h", "30 min", "1 h 30 min" */
    public static function breakText(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return trim(($hours ? "{$hours} h" : '').($rest ? " {$rest} min" : ''));
    }

    /** "09:00-18:00 (pausa 1 h)", "09:00-13:00", or the duration ("Giornata intera"). */
    public function timeLabel(): string
    {
        $times = $this->starts_at && $this->ends_at ? substr($this->starts_at, 0, 5).'-'.substr($this->ends_at, 0, 5) : null;
        if ($times && $this->duration === 'hours' && $this->break_minutes > 0) {
            $times .= ' (pausa '.self::breakText($this->break_minutes).')';
        }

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
