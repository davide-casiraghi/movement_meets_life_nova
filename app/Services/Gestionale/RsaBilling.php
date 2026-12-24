<?php

namespace App\Services\Gestionale;

use App\Enums\InvoiceType;
use App\Enums\PaymentMethod;
use App\Enums\PensionFund;
use App\Enums\TaxRegime;
use App\Enums\VatCode;
use App\Models\Invoice;
use App\Models\RsaDay;
use App\Models\RsaFacility;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * "Fattura il mese" of Giornate RSA: the electronic invoice (TD01) of the unbilled days of a
 * month at an RSA, how it is filled, and the link between the days and the invoice.
 */
class RsaBilling
{
    /** The two statements of the flat-rate regime for an RSA. */
    public const STATEMENTS = "Operazione in franchigia da IVA ai sensi dell'art. 1, commi 54-89, L. 190/2014.\n"
        .'Si richiede la non applicazione della ritenuta alla fonte ai sensi dell\'art. 1, comma 67, L. 190/2014.';

    public const STAMP_THRESHOLD = 77.47;

    public const INPS_RATE = 4;

    /** The days of a month not billed yet. */
    public static function unbilledDays(RsaFacility $rsa, int $year, int $month): Collection
    {
        return $rsa->days()->inMonth($year, $month)->whereNull('invoice_id')->orderBy('date')->get();
    }

    /**
     * The state of "Nuova fattura" for the month: customer, taxes and one line of hours × rate,
     * without patients. Null when nothing is left to bill.
     *
     * @return array<string, mixed>|null
     */
    public static function formData(RsaFacility $rsa, int $year, int $month): ?array
    {
        $days = self::unbilledDays($rsa, $year, $month);

        if ($days->isEmpty()) {
            return null;
        }

        $hours = round((float) $days->sum('hours'), 2);
        $fees = round($hours * (float) $rsa->hourly_rate, 2);
        $contribution = $rsa->inps_contribution ? round($fees * self::INPS_RATE / 100, 2) : 0;
        $decimal = fn (float $value) => rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',') ?: '0';

        return [
            'bill_to' => 'rsa',
            'rsa_facility_id' => $rsa->id,
            'patient_id' => null,
            'rsa_day_ids' => $days->pluck('id')->implode(','),
            'type' => InvoiceType::Electronic->value,
            'payment_method' => PaymentMethod::BankTransfer->value,
            'tax_regime' => TaxRegime::FlatRate->value,
            'client_type' => $rsa->client_type,
            'recipient_code' => $rsa->recipient_code,
            'recipient_pec' => $rsa->pec,
            'pension_fund' => $rsa->inps_contribution ? PensionFund::InpsSeparate->value : null,
            'contribution_enabled' => (bool) $rsa->inps_contribution,
            'contribution_rate' => (string) self::INPS_RATE,
            'contribution_included' => false,
            // 2 € (virtual) when the total, rivalsa included, is over 77,47 €: paid by the RSA.
            'stamp_enabled' => $fees + $contribution > self::STAMP_THRESHOLD,
            'stamp_amount' => '2,00',
            'stamp_charged_to_issuer' => false,
            'stamp_virtual' => true,
            'withholding_enabled' => false,
            'central_text' => self::STATEMENTS,
            'causals' => array_values(array_filter([$rsa->cig ? 'CIG: '.$rsa->cig : null])) ?: [''],
            'paid' => false,
            'paid_on' => null,
            'items' => [(string) \Illuminate\Support\Str::uuid() => [
                'service_id' => null,
                'description' => $rsa->invoiceDescription($year, $month, $hours),
                'unit_price' => number_format((float) $rsa->hourly_rate, 2, ',', ''),
                'quantity' => $decimal($hours),
                'discount' => '0',
                'vat_code' => VatCode::N2_2->value,
                'total' => null,
            ]],
        ];
    }

    /** After "Crea documento": the days of the month (still unbilled) belong to the invoice. */
    public static function link(Invoice $invoice, array $dayIds): int
    {
        return RsaDay::query()
            ->whereKey($dayIds)
            ->where('rsa_facility_id', $invoice->rsa_facility_id)
            ->whereNull('invoice_id')
            ->update(['invoice_id' => $invoice->id]);
    }

    /**
     * A credit note of an RSA with the invoice it refers to ("Num ft. riferimento", e.g. "3/2026"):
     * the days of that invoice are to bill again. Returns that invoice, if found.
     */
    public static function releaseByCreditNote(Invoice $creditNote): ?Invoice
    {
        if ($creditNote->type !== InvoiceType::CreditNote || ! $creditNote->rsa_facility_id || blank($creditNote->reference_number)) {
            return null;
        }

        if (! preg_match('/^\s*0*(\d+)\s*(?:\/\s*(\d{4}))?\s*$/', $creditNote->reference_number, $match)) {
            return null;
        }

        $year = isset($match[2]) && $match[2] !== '' ? (int) $match[2] : ($creditNote->reference_date?->year ?? $creditNote->year);

        $invoice = Invoice::query()->invoices()
            ->where('rsa_facility_id', $creditNote->rsa_facility_id)
            ->where('type', '!=', InvoiceType::CreditNote->value)
            ->where('year', $year)
            ->where('number', (int) $match[1])
            ->first();

        $invoice?->rsaDays()->update(['invoice_id' => null]);

        return $invoice;
    }

    /**
     * "Riepilogo": by RSA and month, the hours and amounts, billed and to bill (newest first).
     *
     * @return Collection<int, array{rsa: RsaFacility, year: int, month: int, label: string, hours: float, amount: float, billed: float, to_bill_hours: float, to_bill: float}>
     */
    public static function summary(?int $year = null): Collection
    {
        return RsaDay::query()
            ->with('facility')
            ->when($year, fn ($query) => $query->whereYear('date', $year))
            ->get()
            ->groupBy(fn (RsaDay $day) => $day->rsa_facility_id.'|'.$day->date->format('Y-m'))
            ->map(function (Collection $days) {
                /** @var RsaDay $first */
                $first = $days->first();
                $rate = (float) $first->facility->hourly_rate;
                $unbilled = $days->whereNull('invoice_id');
                $hours = (float) $days->sum('hours');
                $toBillHours = (float) $unbilled->sum('hours');

                return [
                    'rsa' => $first->facility,
                    'name' => $first->facility->name,
                    'year' => $first->date->year,
                    'month' => $first->date->month,
                    'label' => ucfirst($first->date->locale('it')->translatedFormat('F Y')),
                    'hours' => $hours,
                    'amount' => round($hours * $rate, 2),
                    'billed' => round(($hours - $toBillHours) * $rate, 2),
                    'to_bill_hours' => $toBillHours,
                    'to_bill' => round($toBillHours * $rate, 2),
                ];
            })
            ->sortBy([['year', 'desc'], ['month', 'desc'], ['name', 'asc']])
            ->values();
    }

    /** "Dicembre 2026" */
    public static function monthLabel(int $year, int $month): string
    {
        return ucfirst(Carbon::create($year, $month)->locale('it')->translatedFormat('F Y'));
    }
}
