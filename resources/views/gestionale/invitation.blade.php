{{-- Page of the invitation link: App\Http\Controllers\Gestionale\CollaboratorInvitationController. --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Invito al gestionale</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f3f4f6; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #1f2937; }
        .card { width: min(26rem, calc(100vw - 2rem)); background: #fff; border-radius: 0.75rem; box-shadow: 0 4px 20px rgb(0 0 0 / 0.08); padding: 2rem; }
        h1 { font-size: 1.35rem; margin: 0 0 0.5rem; }
        p { color: #4b5563; font-size: 0.95rem; line-height: 1.5; margin: 0 0 1rem; }
        label { display: block; font-size: 0.875rem; font-weight: 500; margin: 0.9rem 0 0.3rem; }
        input { box-sizing: border-box; width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.6rem 0.75rem; font-size: 0.95rem; }
        input:focus { outline: 2px solid #4f46e5; border-color: transparent; }
        .hint { font-size: 0.78rem; color: #6b7280; margin-top: 0.3rem; }
        .error { font-size: 0.8rem; color: #dc2626; margin-top: 0.3rem; }
        .btn { display: block; width: 100%; box-sizing: border-box; margin-top: 1.4rem; background: #4f46e5; color: #fff; border: 0; border-radius: 0.5rem; padding: 0.7rem; font-size: 0.95rem; font-weight: 600; text-align: center; text-decoration: none; cursor: pointer; }
        .btn:hover { background: #4338ca; }
    </style>
</head>
<body>
    <main class="card">
        @if ($accepted)
            <h1>Invito accettato</h1>
            <p>Ora puoi accedere al gestionale con {{ $member->user->email }}. Al primo accesso attiverai la verifica in due passaggi.</p>
            <a class="btn" href="{{ $loginUrl }}">Accedi al gestionale</a>
        @elseif (! $member)
            <h1>Invito non valido</h1>
            <p>Il link è scaduto o è già stato usato. Chiedi allo studio di inviarti un nuovo invito.</p>
            <a class="btn" href="{{ $loginUrl }}">Vai all'accesso</a>
        @else
            <h1>Benvenuto, {{ $member->first_name }}</h1>
            <p>Sei stato invitato nel gestionale come <strong>{{ mb_strtolower($member->roleLabel()) }}</strong> con l'indirizzo {{ $member->user->email }}.</p>
            <form method="post" action="{{ route('filament.gestionale.invitation.accept', ['token' => $token]) }}">
                @csrf
                <label for="first_name">Nome</label>
                <input id="first_name" type="text" name="first_name" value="{{ old('first_name', $member->first_name) }}" autocomplete="given-name" required maxlength="255">
                @error('first_name')<div class="error">{{ $message }}</div>@enderror
                <label for="last_name">Cognome</label>
                <input id="last_name" type="text" name="last_name" value="{{ old('last_name', $member->last_name) }}" autocomplete="family-name" required maxlength="255">
                @error('last_name')<div class="error">{{ $message }}</div>@enderror
                @if ($member->new_account)
                    <label for="password">Scegli la password</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" required>
                    <div class="hint">Almeno 12 caratteri, con maiuscole, minuscole e numeri.</div>
                    @error('password')<div class="error">{{ $message }}</div>@enderror
                    <label for="password_confirmation">Ripeti la password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                @else
                    <p>Hai già un account con questo indirizzo: accetta l'invito e accedi con la tua password.</p>
                @endif
                <button type="submit" class="btn">Accetta l'invito</button>
            </form>
        @endif
    </main>
</body>
</html>
