{{-- Page of "Disattiva i promemoria" (App\Http\Controllers\StopRemindersController). States: confirm, done, already. --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Promemoria degli appuntamenti</title>
    <style>
        body { margin: 0; min-height: 100vh; background: #f3f4f6; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #1f2937; }
        .wrap { display: grid; place-items: center; min-height: 100vh; padding: 1rem; box-sizing: border-box; }
        .card { width: min(30rem, 100%); background: #fff; border-radius: 0.75rem; box-shadow: 0 4px 20px rgb(0 0 0 / 0.08); padding: 2rem; box-sizing: border-box; }
        h1 { font-size: 1.35rem; margin: 0 0 0.5rem; }
        p { color: #4b5563; font-size: 0.95rem; line-height: 1.5; margin: 0 0 0.5rem; }
        .btn { display: block; width: 100%; box-sizing: border-box; margin-top: 1.4rem; background: #4f46e5; color: #fff; border: 0; border-radius: 0.5rem; padding: 0.8rem; font-size: 1rem; font-weight: 600; cursor: pointer; }
        .btn:hover { background: #4338ca; }
    </style>
</head>
<body>
<div class="wrap">
    <main class="card">
        @if ($state === 'done')
            <h1>Promemoria disattivati</h1>
            <p>Non riceverà più promemoria degli appuntamenti{{ $patientName !== '' ? ' di '.$patientName : '' }}. Se cambia idea, lo dica allo studio.</p>
        @elseif ($state === 'already')
            <h1>Promemoria non attivi</h1>
            <p>I promemoria degli appuntamenti sono già disattivati. Se vuole riceverli di nuovo, lo dica allo studio.</p>
        @else
            <h1>Gentile{{ $firstName !== '' ? ' '.$firstName : '' }}</h1>
            @if ($patientName !== '')
                <p>Vuole smettere di ricevere i promemoria degli appuntamenti di {{ $patientName }}? Gli appuntamenti restano confermati.</p>
            @else
                <p>Vuole smettere di ricevere i promemoria degli appuntamenti? I suoi appuntamenti restano confermati.</p>
            @endif
            <form method="post" action="{{ $action }}">
                @csrf
                <button type="submit" class="btn">Disattiva i promemoria</button>
            </form>
        @endif
    </main>
</div>
</body>
</html>
