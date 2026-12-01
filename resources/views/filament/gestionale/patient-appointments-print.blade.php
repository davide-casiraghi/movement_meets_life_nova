{{-- Print-out of the patient's appointments ("Stampa" of the "Appuntamenti" tab). --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Appuntamenti · {{ $patient->full_name }}</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #111827; margin: 2rem; font-size: 14px; }
        h1 { font-size: 1.4rem; margin: 0 0 0.25rem; }
        h2 { font-size: 1.05rem; margin: 1.75rem 0 0.5rem; }
        p { margin: 0; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.45rem 0.5rem; border-bottom: 1px solid #d1d5db; text-align: left; }
        th { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.04em; color: #4b5563; }
        .num { text-align: right; }
        .empty { color: #6b7280; padding: 0.5rem 0; }
        @media print { body { margin: 0; } }
    </style>
</head>
<body onload="window.print()">
    @if ($logo = \App\Support\Gestionale\Studio::logoDataUri())<img src="{{ $logo }}" alt="" style="max-width: 220px; max-height: 70px; margin-bottom: 1rem">@endif
    <h1>Appuntamenti di {{ $patient->full_name }}</h1>
    <p>Stampato il {{ now($timezone)->format('d/m/Y H:i') }}</p>

    @foreach (['Prossimi appuntamenti' => $upcoming, 'Appuntamenti passati' => $past] as $title => $appointments)
        <h2>{{ $title }} ({{ $appointments->count() }})</h2>
        @if ($appointments->isEmpty())
            <p class="empty">Nessun appuntamento.</p>
        @else
            <table>
                <thead><tr><th>Data</th><th>Ora</th><th>Trattamento</th><th class="num">Prezzo</th><th>Pagato</th></tr></thead>
                <tbody>
                    @foreach ($appointments as $appointment)
                        @php($start = $appointment->starts_at->setTimezone($timezone)->locale('it'))
                        <tr>
                            <td>{{ ucfirst($start->translatedFormat('D j M Y')) }}</td>
                            <td>{{ $start->format('H:i') }} - {{ $appointment->ends_at->setTimezone($timezone)->format('H:i') }}</td>
                            <td>{{ $appointment->title }}</td>
                            <td class="num">{{ (float) $appointment->price > 0 ? number_format((float) $appointment->price, 2, ',', '.').' €' : '—' }}</td>
                            <td>{{ (float) $appointment->price > 0 ? ($appointment->paid ? 'Sì' : 'No') : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach
</body>
</html>
