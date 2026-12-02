{{-- Page of the "Invia questionario" link: App\Http\Controllers\QuestionnaireController.
     States: invalid, verify (date of birth), fill, done. Nothing about the patient but the first name. --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Questionario</title>
    <style>
        body { margin: 0; min-height: 100vh; background: #f3f4f6; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #1f2937; }
        .wrap { display: grid; place-items: center; min-height: 100vh; padding: 1rem; box-sizing: border-box; }
        .card { width: min(26rem, 100%); background: #fff; border-radius: 0.75rem; box-shadow: 0 4px 20px rgb(0 0 0 / 0.08); padding: 2rem; box-sizing: border-box; }
        .card-wide { width: min(46rem, 100%); }
        h1 { font-size: 1.35rem; margin: 0 0 0.5rem; }
        p.lead { color: #4b5563; font-size: 0.95rem; line-height: 1.5; margin: 0 0 1rem; }
        label { display: block; font-size: 0.875rem; font-weight: 500; margin: 0.9rem 0 0.3rem; }
        input[type=date] { box-sizing: border-box; width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.6rem 0.75rem; font-size: 1rem; font-family: inherit; }
        input:focus { outline: 2px solid #4f46e5; border-color: transparent; }
        .error { font-size: 0.85rem; color: #dc2626; margin-top: 0.4rem; }
        .error-box { margin: 0 0 1rem; padding: 0.7rem 0.9rem; border-radius: 0.5rem; background: #fef2f2; color: #b91c1c; font-size: 0.9rem; }
        .btn { display: block; width: 100%; box-sizing: border-box; margin-top: 1.4rem; background: #4f46e5; color: #fff; border: 0; border-radius: 0.5rem; padding: 0.8rem; font-size: 1rem; font-weight: 600; cursor: pointer; }
        .btn:hover { background: #4338ca; }
        .sheet { font-size: 0.95rem; line-height: 1.5; }
        .sheet h2 { font-size: 1.15rem; font-weight: 700; margin: 1rem 0 0.75rem; }
        .sheet p + p { margin-top: 0.75rem; }
        .sheet img { max-width: 100%; }
        /* The score is for the physiotherapist. */
        .sheet .gest-total, .sheet .gest-mc-score { display: none; }
        .sheet .gest-yn-answer, .sheet .gest-nprs-value, .sheet .gest-mc-option { cursor: pointer; font-size: 0.9rem; }
        .sheet .gest-yn-answer { min-width: 4rem; padding: 0.45rem 1rem; }
        .sheet .gest-mc-option { padding: 0.45rem 0.7rem; }
        .sheet .gest-yn-answer:hover, .sheet .gest-mc-option:hover { border-color: #3b82f6; background: #eff6ff; }
        .sheet .gest-nprs-value:hover { border-color: #65a30d; background: #ecfccb; }
        .sheet .gest-missing { border-color: #fca5a5 !important; background: #fef2f2 !important; }
        @include('filament.gestionale.sheet-fields-styles')
    </style>
</head>
<body>
<div class="wrap">
    @if ($state === 'invalid')
        <main class="card">
            <h1>Link non valido</h1>
            <p class="lead">Il link è scaduto, è già stato usato oppure la data di nascita è stata sbagliata troppe volte. Chiedi allo studio di inviarti un nuovo link.</p>
        </main>
    @elseif ($state === 'done')
        <main class="card">
            <h1>Grazie{{ $firstName ? ', '.$firstName : '' }}!</h1>
            <p class="lead">Il questionario è stato inviato allo studio. Puoi chiudere questa pagina.</p>
        </main>
    @elseif ($state === 'verify')
        <main class="card">
            <h1>Ciao {{ $questionnaire->patient->first_name }}</h1>
            <p class="lead">Per proteggere i tuoi dati, prima di iniziare inserisci la tua data di nascita.</p>
            <form method="post" action="{{ route('questionnaire.verify', ['token' => $token]) }}">
                @csrf
                <label for="birth_date">Data di nascita</label>
                <input id="birth_date" type="date" name="birth_date" required max="{{ now()->format('Y-m-d') }}" autocomplete="bday">
                @error('birth_date')<div class="error">{{ $message }}</div>@enderror
                <button type="submit" class="btn">Continua</button>
            </form>
        </main>
    @else
        <main class="card card-wide">
            <h1>{{ $title }}</h1>
            <p class="lead">Rispondi a tutte le domande, poi premi «Invia» in fondo alla pagina.</p>
            @error('answers')<div class="error-box">{{ $message }}</div>@enderror
            <form method="post" action="{{ route('questionnaire.submit', ['token' => $token]) }}" id="questionnaire-form" novalidate>
                @csrf
                <div class="sheet" id="questionnaire-sheet">{!! $sheet !!}</div>
                <div class="error-box" id="questionnaire-missing" hidden>Rispondi a tutte le domande evidenziate.</div>
                <div id="questionnaire-answers"></div>
                <button type="submit" class="btn">Invia</button>
            </form>
        </main>
        <script>
            (() => {
                const sheet = document.getElementById('questionnaire-sheet');
                const kinds = { 'gest-yn-answer': ['.gest-yn', 'gest-yn-default'], 'gest-nprs-value': ['.gest-nprs', 'gest-nprs-default'], 'gest-mc-option': ['.gest-mc', 'gest-mc-default'] };
                const fields = () => [...sheet.querySelectorAll('[data-field="yesno"], [data-field="nprs"], [data-field="choice"]')];

                // A click chooses the answer (the same classes as the evaluation sheets).
                sheet.addEventListener('click', (event) => {
                    const answer = event.target.closest('.gest-yn-answer, .gest-nprs-value, .gest-mc-option');
                    if (! answer) { return; }
                    const kind = Object.keys(kinds).find((name) => answer.classList.contains(name));
                    const [fieldSelector, chosen] = kinds[kind];
                    const field = answer.closest(fieldSelector);
                    field.querySelectorAll('.' + kind).forEach((other) => other.classList.remove(chosen));
                    answer.classList.add(chosen);
                    field.dataset.default = answer.dataset.value;
                    field.classList.remove('gest-missing');
                });

                // Only the chosen values are sent, in order.
                document.getElementById('questionnaire-form').addEventListener('submit', (event) => {
                    const missing = fields().filter((field) => ! field.dataset.default);
                    missing.forEach((field) => field.classList.add('gest-missing'));
                    document.getElementById('questionnaire-missing').hidden = missing.length === 0;
                    if (missing.length) {
                        event.preventDefault();
                        missing[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                        return;
                    }
                    const box = document.getElementById('questionnaire-answers');
                    box.replaceChildren(...fields().map((field) => Object.assign(document.createElement('input'), { type: 'hidden', name: 'answers[]', value: field.dataset.default })));
                });
            })();
        </script>
    @endif
</div>
</body>
</html>
