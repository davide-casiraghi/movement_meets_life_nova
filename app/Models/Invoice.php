<?php

namespace App\Models;

use App\Contracts\ContainsHealthData;
use App\Enums\InvoiceType;
use App\Enums\PaymentMethod;
use App\Enums\PensionFund;
use App\Enums\TaxRegime;
use App\Enums\WithholdingReason;
use App\Enums\WithholdingType;
use App\Models\Concerns\LogsDataAccess;
use App\Services\Gestionale\InvoiceCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Invoice issued to a patient, or a proforma (kind = "proforma": same data, its
 * own numbering, not a fiscal document). It shows which treatment the patient
 * received, so it is handled as health data (encrypted texts, access log,
 * physiotherapists only).
 */
class Invoice extends Model implements ContainsHealthData
{
    public const KIND_INVOICE = 'invoice';

    public const KIND_PROFORMA = 'proforma';

    use HasFactory;
    use LogsDataAccess;

    protected $guarded = ['id'];

    protected $hidden = ['customer', 'causals', 'notes'];

    protected $attributes = ['kind' => self::KIND_INVOICE];

    protected function casts(): array
    {
        return [
            'type' => InvoiceType::class,
            'payment_method' => PaymentMethod::class,
            'tax_regime' => TaxRegime::class,
            'pension_fund' => PensionFund::class,
            'withholding_type' => WithholdingType::class,
            'withholding_reason' => WithholdingReason::class,
            'withholding_base' => 'decimal:2',
            'issued_on' => 'date',
            'paid_on' => 'date',
            'due_on' => 'date',
            'reference_date' => 'date',
            'paid' => 'boolean',
            'accepted' => 'boolean',
            'sent_at' => 'datetime',
            'contribution_enabled' => 'boolean',
            'contribution_included' => 'boolean',
            'stamp_enabled' => 'boolean',
            'stamp_charged_to_issuer' => 'boolean',
            'stamp_virtual' => 'boolean',
            'withholding_enabled' => 'boolean',
            'contribution_rate' => 'decimal:2',
            'stamp_amount' => 'decimal:2',
            'withholding_rate' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'contribution_amount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'stamp_charged' => 'decimal:2',
            'total' => 'decimal:2',
            'withholding_amount' => 'decimal:2',
            'net_due' => 'decimal:2',
            'customer' => 'encrypted:array',
            'causals' => 'encrypted:array',
            'notes' => 'encrypted',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /** Made out to an RSA ("Fattura il mese"): then no patient. */
    public function rsaFacility(): BelongsTo
    {
        return $this->belongsTo(RsaFacility::class);
    }

    /** The days at the RSA billed by this invoice. */
    public function rsaDays(): HasMany
    {
        return $this->hasMany(RsaDay::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position');
    }

    /** Real invoices (and credit notes), without the proforma. */
    public function scopeInvoices(Builder $query): Builder
    {
        return $query->where('kind', self::KIND_INVOICE);
    }

    public function scopeProformas(Builder $query): Builder
    {
        return $query->where('kind', self::KIND_PROFORMA);
    }

    public function isProforma(): bool
    {
        return $this->kind === self::KIND_PROFORMA;
    }

    public function scopeIssuedIn(Builder $query, int $year, ?int $month = null): Builder
    {
        $query->where('year', $year);

        if ($month) {
            $query->whereMonth('issued_on', $month);
        }

        return $query;
    }

    /** First free number for the year: invoices and credit notes share one sequence, the proforma have their own. */
    public static function nextNumber(int $year, string $kind = self::KIND_INVOICE): int
    {
        return (int) static::query()->where('kind', $kind)->where('year', $year)->max('number') + 1;
    }

    /** The last number of its year (and kind): the only invoice that can be deleted. */
    public function isLastOfItsYear(): bool
    {
        return (int) $this->number === (int) static::query()->where('kind', $this->kind)->where('year', $this->year)->max('number');
    }

    public static function numberTaken(int $year, int $number, string $kind = self::KIND_INVOICE): bool
    {
        return static::query()->where('kind', $kind)->where('year', $year)->where('number', $number)->exists();
    }

    /** "1/2026" */
    protected function displayNumber(): Attribute
    {
        return Attribute::get(fn () => "{$this->number}/{$this->year}");
    }

    /** Recomputes and stores the totals from the saved lines. */
    public function recalculate(): void
    {
        $items = $this->items()->get();
        $amounts = InvoiceCalculator::calculate(
            $items->map(fn (InvoiceItem $item) => [
                'unit_price' => (float) $item->unit_price,
                'quantity' => (float) $item->quantity,
                'discount' => (float) $item->discount,
                'vat_code' => $item->vat_code,
            ])->all(),
            $this->attributesToArray(),
        );

        foreach ($items as $index => $item) {
            $item->updateQuietly(['total' => $amounts['lines'][$index]]);
        }

        $this->updateQuietly(collect($amounts)->only([
            'taxable_amount', 'contribution_amount', 'vat_amount', 'stamp_charged', 'total', 'withholding_amount', 'net_due',
        ])->all());
    }
}
