{{-- Readable copy of an electronic invoice received from the SdI (dompdf): see App\Models\SupplierInvoice::storeXml().
     The legal document is the XML, kept next to it. --}}
@php
    $money = fn ($value) => $value === null ? '' : number_format((float) $value, 2, ',', '.').' €';
    $date = fn (?string $value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d-m-Y') : '';
    $payment = $fattura->payment();
@endphp
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <title>Fattura {{ $fattura->number() }} - {{ $fattura->supplier() }}</title>
    <style>
        @page { margin: 44px 44px 40px 44px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; line-height: 1.35; color: #111; }
        table { border-collapse: collapse; width: 100%; }
        td, th { padding: 0; vertical-align: top; }
        .note { font-size: 9px; color: #555; margin-bottom: 18px; }
        .parties td { width: 50%; padding-right: 16px; }
        .label { font-size: 9.5px; color: #555; text-transform: uppercase; letter-spacing: 0.04em; }
        .name { font-size: 14px; font-weight: bold; margin-top: 2px; }
        .doc { margin-top: 22px; }
        .doc td { padding: 4px 8px; border: 1px solid #e5e7eb; }
        .lines { margin-top: 18px; }
        .lines th { background: #e5e7eb; font-weight: bold; text-align: left; padding: 6px 7px; }
        .lines td { padding: 5px 7px; border-bottom: 1px solid #e5e7eb; }
        .r { text-align: right; }
        .summary { width: 60%; margin-left: 40%; margin-top: 16px; }
        .summary th { text-align: left; font-size: 9.5px; color: #555; padding: 3px 0; border-bottom: 1px solid #e5e7eb; }
        .summary td { padding: 3px 0; }
        .total td { font-size: 15px; font-weight: bold; padding-top: 10px; }
        .box { margin-top: 20px; border: 1px solid #e5e7eb; padding: 8px 10px; }
    </style>
</head>
<body>
    <div class="note">Copia leggibile della fattura elettronica ricevuta dallo SdI. Il documento valido è il file XML.</div>

    <table class="parties">
        <tr>
            <td>
                <div class="label">Fornitore</div>
                <div class="name">{{ $fattura->supplier() }}</div>
                @if ($fattura->supplierVat())<div>P.IVA / C.F. {{ $fattura->supplierVat() }}</div>@endif
            </td>
            <td>
                <div class="label">Cliente</div>
                <div class="name">{{ $fattura->customer() }}</div>
            </td>
        </tr>
    </table>

    <table class="doc">
        <tr>
            <td><span class="label">Tipo documento</span><br>{{ $fattura->documentType() }}</td>
            <td><span class="label">Numero</span><br>{{ $fattura->number() }}</td>
            <td><span class="label">Data</span><br>{{ $date($fattura->date()) }}</td>
        </tr>
    </table>

    @if ($fattura->causale())
        <div class="box"><span class="label">Causale</span><br>{{ $fattura->causale() }}</div>
    @endif

    <table class="lines">
        <thead>
            <tr><th>Descrizione</th><th class="r">Quantità</th><th class="r">Prezzo unitario</th><th class="r">IVA %</th><th class="r">Totale</th></tr>
        </thead>
        <tbody>
            @foreach ($fattura->lines() as $line)
                <tr>
                    <td>{{ $line['description'] }}</td>
                    <td class="r">{{ $line['quantity'] !== null ? rtrim(rtrim(number_format((float) $line['quantity'], 2, ',', '.'), '0'), ',') : '' }}</td>
                    <td class="r">{{ $money($line['unit_price']) }}</td>
                    <td class="r">{{ $line['vat_rate'] !== null ? rtrim(rtrim(number_format((float) $line['vat_rate'], 2, ',', '.'), '0'), ',') : '' }}</td>
                    <td class="r">{{ $money($line['total']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr><th>IVA %</th><th>Natura</th><th class="r">Imponibile</th><th class="r">Imposta</th></tr>
        @foreach ($fattura->summary() as $row)
            <tr>
                <td>{{ $row['vat_rate'] !== null ? rtrim(rtrim(number_format((float) $row['vat_rate'], 2, ',', '.'), '0'), ',') : '' }}</td>
                <td>{{ $row['nature'] }}</td>
                <td class="r">{{ $money($row['taxable']) }}</td>
                <td class="r">{{ $money($row['vat']) }}</td>
            </tr>
        @endforeach
        <tr class="total"><td colspan="2">Totale documento</td><td colspan="2" class="r">{{ $money($fattura->total()) }}</td></tr>
    </table>

    @if ($payment['due_on'] || $payment['iban'])
        <div class="box">
            <span class="label">Pagamento</span><br>
            @if ($payment['due_on'])Scadenza: {{ $date($payment['due_on']) }}@endif
            @if ($payment['amount']) · Importo: {{ $money($payment['amount']) }}@endif
            @if ($payment['iban'])<br>IBAN: {{ $payment['iban'] }}@endif
        </div>
    @endif
</body>
</html>
