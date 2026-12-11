{{-- Page of the "Firma a distanza" link: App\Http\Controllers\SignatureController.
     States: invalid, verify (patient's date of birth), sign, done. --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Firma dei documenti</title>
    <style>
        body { margin: 0; min-height: 100vh; background: #f3f4f6; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #1f2937; }
        .wrap { display: grid; place-items: center; min-height: 100vh; padding: 1rem; box-sizing: border-box; }
        .card { width: min(26rem, 100%); background: #fff; border-radius: 0.75rem; box-shadow: 0 4px 20px rgb(0 0 0 / 0.08); padding: 2rem; box-sizing: border-box; }
        .card-wide { width: min(48rem, 100%); }
        h1 { font-size: 1.35rem; margin: 0 0 0.5rem; }
        h2 { font-size: 1.05rem; margin: 1.75rem 0 0.6rem; }
        p.lead { color: #4b5563; font-size: 0.95rem; line-height: 1.5; margin: 0 0 1rem; }
        label.field { display: block; font-size: 0.875rem; font-weight: 500; margin: 0.9rem 0 0.3rem; }
        input[type=date], input#birth_date { box-sizing: border-box; width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.6rem 0.75rem; font-size: 1rem; font-family: inherit; }
        input:focus { outline: 2px solid #4f46e5; border-color: transparent; }
        .error { font-size: 0.85rem; color: #dc2626; margin-top: 0.4rem; }
        .error-box { margin: 0 0 1rem; padding: 0.7rem 0.9rem; border-radius: 0.5rem; background: #fef2f2; color: #b91c1c; font-size: 0.9rem; }
        .btn { display: block; width: 100%; box-sizing: border-box; margin-top: 1.4rem; background: #4f46e5; color: #fff; border: 0; border-radius: 0.5rem; padding: 0.8rem; font-size: 1rem; font-weight: 600; cursor: pointer; text-align: center; text-decoration: none; }
        .btn:hover { background: #4338ca; }
        /* Each document in its own scrolling box, with its title above. */
        .doc + .doc { margin-top: 1.25rem; }
        .doc h3 { font-size: 1rem; margin: 0 0 0.5rem; }
        .doc-body { max-height: 45vh; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 1rem 1.25rem; background: #fafafa; font-size: 0.92rem; line-height: 1.5; }
        .doc-body p, .doc-body ul, .doc-body ol { margin: 0 0 0.6rem; }
        .doc-body img { max-width: 100%; }
        .consent { padding: 0.75rem 0; border-top: 1px solid #f3f4f6; }
        .consent-name { font-weight: 600; font-size: 0.95rem; }
        .consent-desc { color: #6b7280; font-size: 0.85rem; margin: 0.15rem 0 0.4rem; }
        .choices { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .choice { display: inline-flex; align-items: center; gap: 0.4rem; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.45rem 0.8rem; font-size: 0.92rem; cursor: pointer; }
        .choice:has(input:checked) { border-color: #4f46e5; background: #eef2ff; }
        .read { display: flex; gap: 0.5rem; align-items: flex-start; margin-top: 1rem; font-size: 0.92rem; }
        .pad { position: relative; border: 2px dashed #c7d2fe; border-radius: 0.75rem; background: #fff; }
        .pad canvas { display: block; width: 100%; height: auto; aspect-ratio: 3 / 1; touch-action: none; cursor: crosshair; position: relative; z-index: 1; }
        .pad-line { position: absolute; left: 8%; right: 8%; bottom: 24%; border-bottom: 1px solid #9ca3af; pointer-events: none; }
        .pad-hint { position: absolute; left: 0; right: 0; top: 40%; text-align: center; color: #9ca3af; font-size: 0.95rem; pointer-events: none; }
        .pad-tools { display: flex; justify-content: space-between; gap: 1rem; margin-top: 0.4rem; font-size: 0.82rem; color: #6b7280; }
        .pad-clear { background: none; border: 0; color: #dc2626; font-weight: 600; cursor: pointer; font-size: 0.85rem; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body>
<div class="wrap">
    @if ($state === 'invalid')
        <main class="card">
            <h1>Link non valido</h1>
            <p class="lead">Il link è scaduto, è già stato usato, è stato annullato oppure la data di nascita è stata sbagliata troppe volte. Chiedi allo studio di inviarti un nuovo link.</p>
        </main>
    @elseif ($state === 'done')
        <main class="card">
            <h1>Grazie{{ $firstName ? ', '.$firstName : '' }}!</h1>
            <p class="lead">I documenti sono stati firmati e inviati allo studio.@if ($emailed) Riceverai una copia per email.@endif</p>
            <a href="{{ $downloadUrl }}" class="btn">Scarica la copia firmata</a>
        </main>
    @elseif ($state === 'verify')
        <main class="card">
            <h1>Ciao{{ $firstName ? ' '.$firstName : '' }}</h1>
            <p class="lead">Per proteggere i dati, prima di leggere i documenti inserisci la data di nascita {{ $signature->signer === 'patient' ? 'tua' : 'del paziente ('.$signature->patient->first_name.')' }}.</p>
            <form method="post" action="{{ route('signature.verify', ['token' => $token]) }}">
                @csrf
                <label class="field" for="birth_date">Data di nascita</label>
                <x-birth-date-input />
                @error('birth_date')<div class="error">{{ $message }}</div>@enderror
                <button type="submit" class="btn">Continua</button>
            </form>
        </main>
    @else
        <main class="card card-wide">
            <h1>Documenti da firmare</h1>
            <p class="lead">Leggi i documenti, scegli se dare ciascun consenso, poi firma in fondo alla pagina. Firma: <strong>{{ $signerName }}</strong>.</p>
            @if ($errors->any())<div class="error-box">Controlla i campi segnati in rosso.</div>@endif

            <form method="post" action="{{ route('signature.submit', ['token' => $token]) }}" novalidate>
                @csrf
                <div class="docs">
                    @foreach ($documents as $document)
                        <article class="doc">
                            <h3>{{ $document['name'] }}</h3>
                            <div class="doc-body">{!! $document['html'] !!}</div>
                        </article>
                    @endforeach
                </div>

                @if ($consentTypes->isNotEmpty())
                    <h2>Consensi</h2>
                    @foreach ($consentTypes as $type)
                        <div class="consent">
                            <div class="consent-name">{{ $type->name }}@if ($type->is_required) (obbligatorio)@endif</div>
                            @if ($type->description)<div class="consent-desc">{{ $type->description }}</div>@endif
                            <div class="choices">
                                <label class="choice"><input type="radio" name="consents[{{ $type->id }}]" value="granted" @checked(old("consents.{$type->id}") === 'granted')> Acconsento</label>
                                <label class="choice"><input type="radio" name="consents[{{ $type->id }}]" value="denied" @checked(old("consents.{$type->id}") === 'denied')> Non acconsento</label>
                            </div>
                            @error("consents.{$type->id}")<div class="error">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                @endif

                <h2>Firma</h2>
                <div x-data="{
                        signed: false, drawing: false, last: null,
                        init() { const ctx = this.$refs.canvas.getContext('2d'); ctx.lineWidth = 3.2; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#111827'; ctx.fillStyle = '#111827'; },
                        point(e) { const c = this.$refs.canvas, r = c.getBoundingClientRect(); return { x: (e.clientX - r.left) * c.width / r.width, y: (e.clientY - r.top) * c.height / r.height }; },
                        start(e) { e.preventDefault(); this.$refs.canvas.setPointerCapture(e.pointerId); this.drawing = true; this.last = this.point(e); const ctx = this.$refs.canvas.getContext('2d'); ctx.beginPath(); ctx.arc(this.last.x, this.last.y, 1.6, 0, Math.PI * 2); ctx.fill(); },
                        move(e) { if (! this.drawing) return; e.preventDefault(); const next = this.point(e), ctx = this.$refs.canvas.getContext('2d'); ctx.beginPath(); ctx.moveTo(this.last.x, this.last.y); ctx.lineTo(next.x, next.y); ctx.stroke(); this.last = next; },
                        end() { if (! this.drawing) return; this.drawing = false; this.signed = true; this.$refs.input.value = this.$refs.canvas.toDataURL('image/png'); },
                        clear() { const c = this.$refs.canvas; c.getContext('2d').clearRect(0, 0, c.width, c.height); this.signed = false; this.$refs.input.value = ''; },
                    }">
                    <div class="pad">
                        <canvas x-ref="canvas" width="900" height="300" aria-label="Riquadro per la firma"
                                x-on:pointerdown="start($event)" x-on:pointermove="move($event)" x-on:pointerup="end()" x-on:pointercancel="end()"></canvas>
                        <div class="pad-line" aria-hidden="true"></div>
                        <span class="pad-hint" x-show="! signed">Firma qui con il dito o il mouse</span>
                    </div>
                    <input type="hidden" name="signature" x-ref="input">
                    <div class="pad-tools">
                        <span>{{ $signerName }}</span>
                        <button type="button" class="pad-clear" x-on:click="clear()" x-show="signed" x-cloak>Cancella e rifirma</button>
                    </div>
                    @error('signature')<div class="error">{{ $message }}</div>@enderror
                </div>

                <label class="read"><input type="checkbox" name="read" value="1" @checked(old('read'))> <span>Ho letto i documenti e confermo le scelte sui consensi.</span></label>
                @error('read')<div class="error">{{ $message }}</div>@enderror

                <button type="submit" class="btn">Firma</button>
            </form>
        </main>
    @endif
</div>
@if ($state === 'sign')
    {{-- Alpine (bundled with Livewire, served by the app) for the signature box. --}}
    @livewireScripts
@endif
</body>
</html>
