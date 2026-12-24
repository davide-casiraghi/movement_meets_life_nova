<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * An RSA (residenza sanitaria assistenziale) where the physiotherapist works, paid by the hour and
 * invoiced monthly with an electronic invoice (Clienti › Anagrafica RSA). Holds only the data of the
 * facility, never of its patients.
 */
class RsaFacility extends Model
{
    public const CLIENT_TYPES = ['private' => 'Privato', 'public_administration' => 'Pubblica amministrazione'];

    /** The description of the invoice line: {mese}, {anno} and {ore} are replaced. */
    public const DEFAULT_DESCRIPTION = 'Prestazioni professionali di fisioterapia, {mese} {anno}, n. {ore} ore.';

    public const DEFAULT_COLOR = '#0d9488';

    /** The usual lunch break: 1 hour. */
    public const DEFAULT_BREAK = 60;

    protected $fillable = [
        'name', 'vat_number', 'fiscal_code', 'address', 'postal_code', 'city', 'province', 'country',
        'client_type', 'recipient_code', 'pec', 'cig', 'email', 'phone',
        'hourly_rate', 'full_day_hours', 'half_day_hours', 'default_break_minutes', 'invoice_description', 'inps_contribution',
        'color', 'notes', 'is_active',
    ];

    protected $attributes = [
        'country' => 'IT',
        'client_type' => 'private',
        'color' => self::DEFAULT_COLOR,
        'invoice_description' => self::DEFAULT_DESCRIPTION,
        'default_break_minutes' => self::DEFAULT_BREAK,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'hourly_rate' => 'decimal:2',
            'full_day_hours' => 'decimal:2',
            'half_day_hours' => 'decimal:2',
            'default_break_minutes' => 'integer',
            'inps_contribution' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function days(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RsaDay::class);
    }

    public function invoices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** With days or invoices it is kept (they refer to it): it can only be made not active. */
    public function isInUse(): bool
    {
        return $this->days()->exists() || $this->invoices()->exists();
    }

    /** The durations it allows: "Ore", and the full or half day once their hours are set. */
    public function durations(): array
    {
        return array_filter(RsaDay::DURATIONS, fn (string $label, string $key) => match ($key) {
            'full_day' => (float) $this->full_day_hours > 0,
            'half_day' => (float) $this->half_day_hours > 0,
            default => true,
        }, ARRAY_FILTER_USE_BOTH);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isPublicAdministration(): bool
    {
        return $this->client_type === 'public_administration';
    }

    /** "Via Roma 1, 20100 Milano (MI)" */
    public function fullAddress(): string
    {
        $city = trim(implode(' ', array_filter([$this->postal_code, $this->city])).($this->province ? " ({$this->province})" : ''));

        return implode(', ', array_filter([$this->address, $city]));
    }

    /** The description of the invoice line of a month, e.g. "…, dicembre 2026, n. 40 ore." */
    public function invoiceDescription(int $year, int $month, float $hours): string
    {
        $monthName = \Illuminate\Support\Carbon::create($year, $month)->locale('it')->translatedFormat('F');
        $hoursText = rtrim(rtrim(number_format($hours, 2, ',', ''), '0'), ',');

        return strtr($this->invoice_description ?: self::DEFAULT_DESCRIPTION, ['{mese}' => $monthName, '{anno}' => (string) $year, '{ore}' => $hoursText]);
    }
}
