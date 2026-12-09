{{-- PDF of a treatment of the Diario trattamenti (dompdf): see App\Services\Gestionale\TreatmentNoteSender. --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <title>Trattamento del {{ $date }}</title>
    <style>
        @page { margin: 48px 50px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 12px; line-height: 1.45; color: #111; }
        .studio { font-size: 11px; color: #4b5563; }
        h1 { margin: 14px 0 2px; font-size: 18px; }
        .patient { margin: 0 0 18px; padding-bottom: 10px; border-bottom: 1px solid #e5e7eb; color: #374151; }
        .body p { margin: 0 0 8px; }
        .body ul, .body ol { margin: 0 0 8px; padding-left: 20px; }
        .body table { border-collapse: collapse; }
        .body td, .body th { border: 1px solid #d1d5db; padding: 3px 5px; }
        .body img { max-width: 100%; }
    </style>
</head>
<body>
    @if ($studio !== '')<div class="studio">{{ $studio }}</div>@endif
    <h1>Trattamento del {{ $date }}</h1>
    <p class="patient">{{ $patient->first_name }} {{ $patient->last_name }}</p>
    <div class="body">{!! $body !!}</div>
</body>
</html>
