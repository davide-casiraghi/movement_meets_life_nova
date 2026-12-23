{{-- PDF of a proforma or an invoice (dompdf): see App\Services\Gestionale\ProformaPdf. --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} {{ $proforma->display_number }}</title>
    <style>
        @page { margin: 48px 46px 40px 46px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11.5px; line-height: 1.3; color: #111; }
        table { border-collapse: collapse; width: 100%; }
        td, th { padding: 0; vertical-align: top; }
        .muted { color: #333; }
        .small { font-size: 10px; }
        .head td { font-size: 12.5px; }
        .parties { margin-top: 70px; }
        .parties .label { font-size: 10.5px; }
        .parties .name { font-size: 14px; }
        .lines { margin-top: 26px; }
        .lines th { background: #e5e7eb; font-weight: bold; text-align: left; padding: 6px 7px; }
        .lines td { padding: 5px 7px; border: 1px solid #e5e7eb; border-top: 0; }
        .lines .c { text-align: center; }
        .lines .r { text-align: right; }
        .totals { width: 52%; margin-left: 48%; margin-top: 14px; }
        .totals td { padding: 3px 0; font-size: 11px; }
        .totals .r { text-align: right; }
        .totals .grand td { font-size: 16px; padding-top: 8px; }
        .central { margin-top: 26px; border: 1px solid #e5e7eb; padding: 8px 10px; font-size: 10.5px; }
        .payment { position: absolute; left: 0; right: 0; bottom: 70px; }
        .payment h4 { font-size: 12.5px; font-weight: normal; margin: 10px 0 1px; }
        .payment .bank td { padding: 2px 0; }
        .footer { position: absolute; left: 0; right: 0; bottom: 0; font-size: 7.5px; line-height: 1.35; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td style="width: 50%">
                <table style="width: 250px">
                    <tr><td>{{ $title }}</td><td style="text-align: right">{{ $proforma->display_number }}</td></tr>
                    <tr><td>Data</td><td style="text-align: right">{{ $proforma->issued_on->format('d-m-Y') }}</td></tr>
                    @if ($proforma->reference_number || $proforma->reference_date)
                        <tr><td>Rif. fattura</td><td style="text-align: right">{{ $proforma->reference_number }}{{ $proforma->reference_number && $proforma->reference_date ? ' del ' : '' }}{{ $proforma->reference_date?->format('d-m-Y') }}</td></tr>
                    @endif
                </table>
            </td>
            <td style="width: 50%; text-align: right; padding-top: 15px">
                @if ($logo)<img src="{{ $logo }}" alt="" style="max-width: 200px; max-height: 70px; margin-bottom: 8px"><br>@endif
                @if (filled($studio['phone']))Cell: {{ $studio['phone'] }}<br>@endif
                @if (filled($email))Email: {{ $email }}@endif
            </td>
        </tr>
    </table>

    <table class="parties">
        <tr>
            <td style="width: 50%">
                <div class="label">Fisioterapista</div>
                <div class="name">{{ $practitioner }}</div>
                <div style="margin-top: 22px">
                    @if (filled($studio['vat_number']))P.IVA: {{ $studio['vat_number'] }}<br>@endif
                    @if (filled($studio['tax_code'] ?? null))C.F.: {{ $studio['tax_code'] }}<br>@endif
                    {{ $studio['street'] }}<br>
                    {{ trim($studio['postal_code'].' - '.$studio['city'].($studio['province'] ? " ({$studio['province']})" : '')) }}
                </div>
            </td>
            <td style="width: 50%">
                <div class="label">Spett.le</div>
                <div style="font-weight: bold; font-size: 12.5px">{{ $customer['name'] ?? '' }}</div>
                @if (filled($customer['fiscal_code'] ?? null))<div>C.F: {{ $customer['fiscal_code'] }}</div>@endif
                @if (filled($customer['vat_number'] ?? null))<div>P.IVA: {{ $customer['vat_number'] }}</div>@endif
                <div style="margin-top: 14px">
                    {{ $customer['address'] ?? '' }}<br>
                    {{ $customerCity }}
                </div>
            </td>
        </tr>
    </table>

    <table class="lines">
        <thead>
            <tr>
                <th>Descrizione</th>
                <th class="r" style="width: 70px">Prezzo</th>
                <th class="c" style="width: 70px">Quantità</th>
                <th class="c" style="width: 60px">IVA</th>
                <th class="c" style="width: 100px">Totale</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item['description'] }}</td>
                    <td class="r">{{ $item['price'] }}</td>
                    <td class="c">{{ $item['quantity'] }}</td>
                    <td class="c">{{ $item['vat'] }}</td>
                    <td class="c">{{ $item['total'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        @foreach ($totals as [$label, $amount])
            <tr><td>{{ $label }}</td><td class="r">{{ $amount }}</td></tr>
        @endforeach
        <tr class="grand"><td>Totale</td><td class="r"><strong>{{ $total }}</strong></td></tr>
        @if ($withholding)
            <tr><td>Ritenuta d'acconto</td><td class="r">- {{ $withholding }}</td></tr>
            <tr class="grand"><td>Netto a pagare</td><td class="r"><strong>{{ $netDue }}</strong></td></tr>
        @endif
    </table>

    @if (filled($proforma->central_text))
        <div class="central">{!! nl2br(e($proforma->central_text)) !!}</div>
    @endif

    @if (filled($proforma->causals))
        <div class="central">{!! collect($proforma->causals)->map(fn ($c) => e($c))->implode('<br>') !!}</div>
    @endif

    <div class="payment">
        <h4>Metodo pagamento</h4>
        <div>{{ $proforma->payment_method?->getLabel() }}</div>
        <h4>Termini pagamento</h4>
        <div>{{ $proforma->due_on?->format('d-m-Y') ?? '-' }}</div>
        <h4>Riferimenti bancari</h4>
        <table class="bank" style="width: auto">
            <tr><td style="width: 70px">Banca</td><td>{{ $proforma->bank_name ?: '-' }}</td></tr>
            <tr><td>IBAN</td><td>{{ $proforma->iban ?: '-' }}</td></tr>
            <tr><td>BIC</td><td>{{ $proforma->bic ?: '-' }}</td></tr>
            <tr><td>Intestato a</td><td>{{ $proforma->bank_holder ?: '-' }}</td></tr>
        </table>
    </div>

    <div class="footer">
        @if ($tsOpposition)Il paziente si oppone alla trasmissione al Sistema TS ai sensi dell'art. 3 del DM 31-07-2015. @endif
        @if (filled($footer)){!! nl2br(e($footer)) !!}@endif
    </div>
</body>
</html>
