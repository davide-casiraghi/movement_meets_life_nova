{{-- PDF viewer page of the gestionale (pdf.js): opened in another tab, e.g. by "Genera" of the Modulistica. --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>{{ $title }}</title>
    @vite('resources/js/gestionale-pdf-viewer.js')
    <style>
        body { margin: 0; background: #525659; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        .bar { position: sticky; top: 0; z-index: 1; display: flex; align-items: center; gap: 1rem; padding: 0.55rem 1rem; background: #323639; color: #f3f4f6; box-shadow: 0 1px 4px rgb(0 0 0 / 0.4); }
        .bar-title { flex: 1; min-width: 0; font-size: 0.95rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .bar-title small { margin-left: 0.6rem; font-weight: 400; color: #d1d5db; }
        .bar-tools { display: flex; align-items: center; gap: 0.35rem; }
        .bar button { border: 0; border-radius: 0.35rem; background: transparent; color: #f3f4f6; font-size: 0.9rem; padding: 0.4rem 0.65rem; cursor: pointer; }
        .bar button:hover { background: rgb(255 255 255 / 0.12); }
        .bar .primary { background: #4f46e5; font-weight: 600; }
        .bar .primary:hover { background: #4338ca; }
        .bar .zoom { min-width: 3.2rem; text-align: center; font-size: 0.85rem; color: #d1d5db; }
        .pages { display: flex; flex-direction: column; align-items: center; gap: 1rem; padding: 1.25rem 0.5rem 2rem; }
        .pages canvas { max-width: 100%; height: auto !important; background: #fff; box-shadow: 0 2px 8px rgb(0 0 0 / 0.45); }
        .status { margin: 4rem auto; color: #f3f4f6; text-align: center; font-size: 0.95rem; }
        /* Inside a modal (Anteprima): compact bar, the page as wide as the frame. */
        .embed .bar { padding: 0.35rem 0.6rem; }
        .embed .bar-title { font-size: 0.85rem; }
        .embed .pages { padding: 0.75rem 0.5rem 1rem; gap: 0.75rem; }
        @media print { body { background: #fff; } .bar { display: none; } .pages { padding: 0; gap: 0; } .pages canvas { box-shadow: none; } }
    </style>
</head>
<body>
    <div data-pdf-viewer data-src="{{ $src }}" data-filename="{{ $filename }}" @if ($embed ?? false) data-fit="width" class="embed" @endif>
        <div class="bar">
            <div class="bar-title">{{ $title }}<small data-page-count></small></div>
            <div class="bar-tools">
                <button type="button" data-zoom-out aria-label="Riduci" title="Riduci">−</button>
                <span class="zoom" data-zoom>125%</span>
                <button type="button" data-zoom-in aria-label="Ingrandisci" title="Ingrandisci">+</button>
                <button type="button" data-print>Stampa</button>
                <button type="button" class="primary" data-download>Scarica</button>
            </div>
        </div>
        <p class="status" data-status>Caricamento del PDF…</p>
        <div class="pages" data-pages></div>
    </div>
</body>
</html>
