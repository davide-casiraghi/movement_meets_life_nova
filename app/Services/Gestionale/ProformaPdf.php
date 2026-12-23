<?php

namespace App\Services\Gestionale;

use App\Support\Gestionale\Studio;
use App\Enums\PensionFund;
use App\Enums\VatCode;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

/**
 * The PDF of a proforma or of an invoice ("Apri PDF", "Invia fattura"; for an electronic invoice
 * a courtesy copy, the invoice being the XML of the SdI): header with the name of the document,
 * number and date, practice and patient, the lines, the totals, the "dicitura centrale",
 * payment and bank details.
 */
class ProformaPdf
{
    public static function render(Invoice $proforma): string
    {
        $proforma->loadMissing('items', 'patient');
        $studio = Studio::config();
        $customer = $proforma->customer ?? [];

        $totals = [['Prestazione', $proforma->taxable_amount]];

        if ((float) $proforma->vat_amount > 0) {
            $totals[] = ['IVA', $proforma->vat_amount];
        }
        if ((float) $proforma->contribution_amount > 0) {
            $totals[] = [self::contributionLabel($proforma), $proforma->contribution_amount];
        }
        if ((float) $proforma->stamp_charged > 0) {
            $totals[] = ['Marca da bollo', $proforma->stamp_charged];
        }

        return Pdf::loadView('pdf.proforma', [
            'proforma' => $proforma,
            'title' => self::title($proforma),
            'practitioner' => trim($studio['title'].' '.($studio['practitioner'] ?: auth()->user()?->getFilamentName())),
            'studio' => $studio,
            'email' => $studio['email'] ?: auth()->user()?->email,
            'customer' => $customer,
            'customerCity' => trim(implode(' - ', array_filter([$customer['postal_code'] ?? null, $customer['city'] ?? null])).(filled($customer['province'] ?? null) ? " ({$customer['province']})" : '')),
            'items' => $proforma->items->map(fn (InvoiceItem $item) => [
                'description' => $item->description,
                'price' => self::money($item->unit_price),
                'quantity' => rtrim(rtrim(number_format((float) $item->quantity, 2, ',', ''), '0'), ','),
                'vat' => self::vat($item->vat_code),
                'total' => self::money($item->total),
            ]),
            'totals' => array_map(fn (array $row) => [$row[0], self::money($row[1])], $totals),
            'total' => self::money($proforma->total),
            'withholding' => (float) $proforma->withholding_amount > 0 ? self::money($proforma->withholding_amount) : null,
            'netDue' => self::money($proforma->net_due),
            'logo' => Studio::logoDataUri(),
            'footer' => ! $proforma->isProforma() || Studio::footerOnProforma() ? Studio::footerText() : null,
            'tsOpposition' => $proforma->patient && ! $proforma->patient->ts_transmission,
        ])->setPaper('a4')->output();
    }

    /** "Proforma", "Fattura sanitaria", "Fattura elettronica", "Nota di credito" */
    public static function title(Invoice $document): string
    {
        return $document->isProforma() ? 'Proforma' : $document->type->getLabel();
    }

    /** "proforma-1-2026-casiraghi-fiorenzo.pdf", "fattura-sanitaria-3-2026-rossi-mario.pdf" */
    public static function filename(Invoice $proforma): string
    {
        return Str::slug(self::title($proforma)." {$proforma->number} {$proforma->year} ".($proforma->customer['name'] ?? '')).'.pdf';
    }

    public static function money(mixed $amount): string
    {
        return number_format((float) $amount, 2, ',', '.').' €';
    }

    private static function vat(mixed $code): string
    {
        $vat = $code instanceof VatCode ? $code : VatCode::tryFrom((string) $code);

        return $vat && $vat->rate() > 0 ? $vat->rate().' %' : (string) ($vat?->value ?? '');
    }

    /** "Rivalsa INPS 4%" or "Contributo integrativo 2%" */
    private static function contributionLabel(Invoice $proforma): string
    {
        $rate = rtrim(rtrim(number_format((float) $proforma->contribution_rate, 2, ',', ''), '0'), ',');
        $inps = in_array($proforma->pension_fund, [PensionFund::InpsSeparate, PensionFund::InpsTraders], true);

        return ($inps ? 'Rivalsa INPS' : 'Contributo integrativo')." {$rate}%";
    }
}
