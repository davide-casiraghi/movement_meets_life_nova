{{-- "Segna come fatto" of the email of a reminder: App\Http\Controllers\ReminderDoneController.
     States: confirm (sends the POST by itself), done, already. --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Reminder</title>
    <style>
        body { margin: 0; min-height: 100vh; background: #f3f4f6; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #1f2937; }
        .wrap { display: grid; place-items: center; min-height: 100vh; padding: 1rem; box-sizing: border-box; }
        .card { width: min(26rem, 100%); background: #fff; border-radius: 0.75rem; box-shadow: 0 4px 20px rgb(0 0 0 / 0.08); padding: 2rem; box-sizing: border-box; text-align: center; }
        .icon { display: inline-grid; place-items: center; width: 3rem; height: 3rem; border-radius: 999px; background: #dcfce7; color: #16a34a; font-size: 1.5rem; margin-bottom: 0.75rem; }
        h1 { font-size: 1.3rem; margin: 0 0 0.5rem; }
        p { color: #4b5563; font-size: 0.95rem; line-height: 1.5; margin: 0; }
        .title { font-weight: 600; color: #1f2937; }
        .btn { display: block; width: 100%; box-sizing: border-box; margin-top: 1.4rem; background: #16a34a; color: #fff; border: 0; border-radius: 0.5rem; padding: 0.8rem; font-size: 1rem; font-weight: 600; cursor: pointer; }
        .btn:hover { background: #15803d; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        @if ($state === 'confirm')
            <h1>Segna come fatto</h1>
            <p class="title">{{ $reminder->title }}</p>
            <form method="POST" action="{{ $action }}" id="reminder-done">
                @csrf
                <button type="submit" class="btn">Segna come fatto</button>
            </form>
            <script>document.getElementById('reminder-done').submit();</script>
        @else
            <div class="icon" aria-hidden="true">✓</div>
            <h1>{{ $state === 'done' ? 'Reminder segnato come fatto' : 'Il reminder era già segnato come fatto' }}</h1>
            <p class="title">{{ $reminder->title }}</p>
            <p>Non riceverai altre notifiche per questo reminder.</p>
        @endif
    </div>
</div>
</body>
</html>
