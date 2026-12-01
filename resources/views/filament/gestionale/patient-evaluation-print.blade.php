{{-- Print-out of an evaluation of the patient ("Stampa" of the "Valutazioni" tab). --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $evaluation->title }} · {{ $evaluation->patient->full_name }}</title>
    @include('filament.gestionale.theme')
    <style>
        body { margin: 0; background: #fff; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        .gest-print-head { max-width: 46rem; margin: 1.5rem auto 0; padding: 0 2.75rem; color: #374151; font-size: 0.85rem; }
        .gest-print-head h1 { margin: 0 0 0.2rem; font-size: 1.35rem; color: #111827; }
        .gest-sheet-preview { box-shadow: none; padding-top: 1rem; }
        @media print { .gest-print-head, .gest-sheet-preview { padding-left: 0; padding-right: 0; } }
    </style>
</head>
<body onload="window.print()">
    <header class="gest-print-head">
        @if ($logo = \App\Support\Gestionale\Studio::logoDataUri())<img src="{{ $logo }}" alt="" style="max-width: 220px; max-height: 70px; margin-bottom: 0.75rem">@endif
        <h1>{{ $evaluation->title }}</h1>
        <div>{{ $evaluation->patient->full_name }}@if ($evaluation->patient->birth_date) · nato/a il {{ $evaluation->patient->birth_date->format('d/m/Y') }}@endif · {{ $evaluation->created_at->setTimezone($timezone)->format('d/m/Y') }}</div>
    </header>
    <main class="gest-sheet-preview">{!! \App\Support\TemplateHtml::sanitize($evaluation->content, images: true) !!}</main>
</body>
</html>
