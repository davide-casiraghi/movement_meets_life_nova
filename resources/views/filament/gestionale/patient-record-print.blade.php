{{-- "Stampa cartella" of the patient page: evaluations and treatment diary (PatientRecordPrintController). --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Cartella · {{ $patient->full_name }}</title>
    @include('filament.gestionale.theme')
    <style>
        body { margin: 0; background: #fff; color: #111827; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        .gest-record { max-width: 46rem; margin: 1.5rem auto 2rem; padding: 0 2.75rem; }
        .gest-record-head { padding-bottom: 1rem; border-bottom: 2px solid #111827; color: #374151; font-size: 0.85rem; }
        .gest-record-head h1 { margin: 0 0 0.25rem; font-size: 1.5rem; color: #111827; }
        .gest-record-section > h2 { margin: 2rem 0 0.75rem; padding-bottom: 0.35rem; border-bottom: 1px solid #d1d5db; font-size: 1.15rem; }
        .gest-record-item { margin-bottom: 1.75rem; break-inside: auto; }
        .gest-record-item + .gest-record-item { padding-top: 1.25rem; border-top: 1px dashed #d1d5db; }
        .gest-record-item-head h3 { margin: 0; font-size: 1.05rem; }
        .gest-record-meta { margin: 0.15rem 0 0.6rem; color: #6b7280; font-size: 0.8rem; }
        .gest-record .gest-sheet-preview { box-shadow: none; padding: 0; max-width: none; margin: 0; }
        .gest-record-note { font-size: 0.9rem; line-height: 1.5; }
        .gest-record-note p, .gest-record-note ul, .gest-record-note ol { margin: 0 0 0.5rem; }
        .gest-record-note ul { list-style: disc; padding-left: 1.25rem; }
        .gest-record-note ol { list-style: decimal; padding-left: 1.25rem; }
        .gest-record-empty { color: #6b7280; font-size: 0.9rem; }
        .gest-record-foot { margin-top: 2rem; color: #9ca3af; font-size: 0.75rem; }
        @media print {
            .gest-record { margin: 0; padding: 0; }
            .gest-record-section { break-before: page; }
            .gest-record-section:first-of-type { break-before: auto; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="gest-record">
        <header class="gest-record-head">
            @if ($logo = \App\Support\Gestionale\Studio::logoDataUri())<img src="{{ $logo }}" alt="" style="max-width: 220px; max-height: 70px; margin-bottom: 0.75rem">@endif
            <h1>Cartella di {{ $patient->full_name }}</h1>
            <div>
                @if ($patient->birth_date) Nato/a il {{ $patient->birth_date->format('d/m/Y') }}@if ($patient->birth_city) a {{ $patient->birth_city }}@endif · @endif
                @if ($patient->fiscal_code) C.F. {{ $patient->fiscal_code }} · @endif
                Stampata il {{ now($timezone)->format('d/m/Y H:i') }}
            </div>
        </header>

        <section class="gest-record-section">
            <h2>Valutazioni ({{ $evaluations->count() }})</h2>
            @forelse ($evaluations as $item)
                @php($isScale = $item instanceof \App\Models\Scales\ScaleResult)
                <article class="gest-record-item">
                    <header class="gest-record-item-head">
                        <h3>{{ $isScale ? $item::scale()::name() : $item->title }}</h3>
                        <p class="gest-record-meta">
                            {{ $item->created_at->setTimezone($timezone)->format('d/m/Y') }}
                            @if ($item->author) · {{ $item->author->getFilamentName() }} @endif
                        </p>
                    </header>
                    <div class="gest-sheet-preview">
                        @if ($isScale)
                            @include('filament.gestionale.scales.scale', ['scale' => $item::scale(), 'mode' => 'show', 'result' => $item, 'print' => true])
                        @else
                            {!! \App\Support\TemplateHtml::sanitize($item->content, images: true) !!}
                        @endif
                    </div>
                </article>
            @empty
                <p class="gest-record-empty">Nessuna valutazione.</p>
            @endforelse
        </section>

        <section class="gest-record-section">
            <h2>Diario trattamenti ({{ $notes->count() }})</h2>
            @forelse ($notes as $note)
                <article class="gest-record-item">
                    <header class="gest-record-item-head">
                        <h3>#{{ $note->number }} · {{ $note->treated_on->locale('it')->translatedFormat('j F Y') }}</h3>
                        @if ($note->author)<p class="gest-record-meta">{{ $note->author->getFilamentName() }}</p>@endif
                    </header>
                    <div class="gest-record-note">{!! \App\Support\TemplateHtml::sanitize($note->body) !!}</div>
                </article>
            @empty
                <p class="gest-record-empty">Nessun trattamento.</p>
            @endforelse
        </section>

        <p class="gest-record-foot">Documento contenente dati sanitari: da conservare in modo riservato.</p>
    </div>
</body>
</html>
