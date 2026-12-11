{{-- Page of the "Chiedi i dati al paziente" link: App\Http\Controllers\PatientDataController.
     States: invalid, fill, done. Nothing about the patient but the first name; the fields start empty.
     Asked: codice fiscale, date of birth, address. --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>I tuoi dati per la fattura</title>
    <style>
        body { margin: 0; min-height: 100vh; background: #f3f4f6; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #1f2937; }
        .wrap { display: grid; place-items: center; min-height: 100vh; padding: 1rem; box-sizing: border-box; }
        .card { width: min(30rem, 100%); background: #fff; border-radius: 0.75rem; box-shadow: 0 4px 20px rgb(0 0 0 / 0.08); padding: 2rem; box-sizing: border-box; }
        h1 { font-size: 1.35rem; margin: 0 0 0.5rem; }
        p.lead { color: #4b5563; font-size: 0.95rem; line-height: 1.5; margin: 0 0 0.5rem; }
        label { display: block; font-size: 0.875rem; font-weight: 500; margin: 0.9rem 0 0.3rem; }
        input, select { box-sizing: border-box; width: 100%; border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.6rem 0.75rem; font-size: 1rem; font-family: inherit; background: #fff; }
        input:focus, select:focus { outline: 2px solid #4f46e5; border-color: transparent; }
        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 0 0.75rem; }
        .choices { display: flex; gap: 1.25rem; }
        .choice { display: inline-flex; align-items: center; gap: 0.4rem; margin: 0; font-weight: 400; font-size: 0.95rem; }
        .choice input { width: auto; margin: 0; }
        [hidden] { display: none !important; }
        .hint { font-size: 0.8rem; color: #6b7280; margin-top: 0.3rem; }
        .error { font-size: 0.85rem; color: #dc2626; margin-top: 0.4rem; }
        .btn { display: block; width: 100%; box-sizing: border-box; margin-top: 1.4rem; background: #4f46e5; color: #fff; border: 0; border-radius: 0.5rem; padding: 0.8rem; font-size: 1rem; font-weight: 600; cursor: pointer; }
        .btn:hover { background: #4338ca; }
        .btn:disabled { opacity: 0.7; cursor: progress; }
    </style>
</head>
<body>
<div class="wrap">
    @if ($state === 'invalid')
        <main class="card">
            <h1>Link non valido</h1>
            <p class="lead">Il link è scaduto oppure è già stato usato. Se devi ancora inviare i tuoi dati, chiedi allo studio un nuovo link.</p>
        </main>
    @elseif ($state === 'done')
        <main class="card">
            <h1>Grazie{{ $firstName ? ', '.$firstName : '' }}!</h1>
            <p class="lead">I tuoi dati sono stati inviati allo studio. Puoi chiudere questa pagina.</p>
        </main>
    @else
        <main class="card">
            <h1>Ciao {{ $firstName }}</h1>
            <p class="lead">Inserisci i tuoi dati per la fattura: codice fiscale, data e luogo di nascita e indirizzo di residenza.</p>
            <form method="post" action="{{ route('patient-data.submit', ['token' => $token]) }}" onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Invio in corso…'">
                @csrf
                <label for="fiscal_code">Codice fiscale</label>
                <input id="fiscal_code" name="fiscal_code" value="{{ old('fiscal_code') }}" maxlength="16" autocomplete="off" autocapitalize="characters" required>
                @error('fiscal_code')<div class="error">{{ $message }}</div>@enderror

                <label for="birth_date">Data di nascita</label>
                <input type="date" id="birth_date" name="birth_date" value="{{ old('birth_date') }}" min="1900-01-02" max="{{ now()->subDay()->format('Y-m-d') }}" autocomplete="bday" required>
                @error('birth_date')<div class="error">{{ $message }}</div>@enderror

                {{-- Place of birth: the municipality from the ISTAT list, or the foreign country. --}}
                <label>Luogo di nascita</label>
                <div class="choices">
                    <label class="choice"><input type="radio" name="birth_abroad" value="0" @checked(old('birth_abroad', '0') === '0') onchange="birthPlace()"> In Italia</label>
                    <label class="choice"><input type="radio" name="birth_abroad" value="1" @checked(old('birth_abroad') === '1') onchange="birthPlace()"> All’estero</label>
                </div>
                @error('birth_abroad')<div class="error">{{ $message }}</div>@enderror
                <div id="birth-italy">
                    <label for="birth_place">Comune di nascita</label>
                    <input id="birth_place" name="birth_place" value="{{ old('birth_place') }}" maxlength="255" list="comuni" placeholder="Es. Torino (TO)" autocomplete="off">
                    <datalist id="comuni">
                        @foreach ($comuni as $comune)<option value="{{ $comune }}">@endforeach
                    </datalist>
                    <p class="hint">Inizia a scrivere e scegli il comune dall’elenco.</p>
                    @error('birth_place')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div id="birth-abroad">
                    <label for="birth_country">Stato di nascita</label>
                    <input id="birth_country" name="birth_country" value="{{ old('birth_country') }}" maxlength="255" placeholder="Es. Francia" autocomplete="off">
                    @error('birth_country')<div class="error">{{ $message }}</div>@enderror
                </div>
                <script>
                    function birthPlace() {
                        const abroad = document.querySelector('input[name=birth_abroad]:checked')?.value === '1';
                        document.getElementById('birth-italy').hidden = abroad;
                        document.getElementById('birth-abroad').hidden = ! abroad;
                        document.getElementById('birth_place').required = ! abroad;
                        document.getElementById('birth_country').required = abroad;
                    }
                    birthPlace();
                </script>

                <label for="address_country">Nazione</label>
                <select id="address_country" name="address_country" required autocomplete="country">
                    @foreach ($countries as $code => $name)
                        <option value="{{ $code }}" @selected(old('address_country', 'IT') === $code)>{{ $name }}</option>
                    @endforeach
                </select>
                @error('address_country')<div class="error">{{ $message }}</div>@enderror

                <label for="address">Indirizzo</label>
                <input id="address" name="address" value="{{ old('address') }}" maxlength="255" placeholder="Es. Via Roma 10" autocomplete="street-address" required>
                @error('address')<div class="error">{{ $message }}</div>@enderror

                <label for="city">Comune</label>
                <input id="city" name="city" value="{{ old('city') }}" maxlength="255" placeholder="Es. Milano" autocomplete="address-level2" required>
                @error('city')<div class="error">{{ $message }}</div>@enderror

                <div class="row">
                    <div>
                        <label for="province">Provincia</label>
                        <input id="province" name="province" value="{{ old('province') }}" maxlength="2" placeholder="Es. MI" autocapitalize="characters" autocomplete="address-level1">
                        @error('province')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label for="postal_code">CAP</label>
                        <input id="postal_code" name="postal_code" value="{{ old('postal_code') }}" maxlength="10" placeholder="Es. 20121" inputmode="numeric" autocomplete="postal-code">
                        @error('postal_code')<div class="error">{{ $message }}</div>@enderror
                    </div>
                </div>
                <p class="hint">Provincia e CAP servono per gli indirizzi in Italia.</p>

                {{-- Only when the patient record has no email. --}}
                @if ($askEmail ?? false)
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255" placeholder="Es. nome@esempio.it" autocomplete="email" inputmode="email" required>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                @endif

                <label for="contact_preference">Come preferisci essere contattato?</label>
                <select id="contact_preference" name="contact_preference" required>
                    <option value="" disabled @selected(old('contact_preference') === null)>Scegli…</option>
                    @foreach ($contactPreferences as $value => $label)
                        <option value="{{ $value }}" @selected(old('contact_preference') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('contact_preference')<div class="error">{{ $message }}</div>@enderror

                {{-- Sistema TS (patient record "Trasmissione Sistema TS"); "no" is the opposition of art. 3 DM 31-07-2015. --}}
                <label>Spese sanitarie nella dichiarazione precompilata</label>
                <p class="hint" style="margin-top: 0;">Le spese per le prestazioni vengono inviate al Sistema Tessera Sanitaria, così le trovi già nella dichiarazione dei redditi precompilata e puoi detrarle. Puoi opporti all’invio.</p>
                <div class="choices">
                    <label class="choice"><input type="radio" name="ts_transmission" value="1" @checked(old('ts_transmission', '1') === '1')> Sì, inviatele</label>
                    <label class="choice"><input type="radio" name="ts_transmission" value="0" @checked(old('ts_transmission') === '0')> No, mi oppongo</label>
                </div>
                @error('ts_transmission')<div class="error">{{ $message }}</div>@enderror

                <button type="submit" class="btn">Invia i miei dati</button>
            </form>
        </main>
    @endif
</div>
</body>
</html>
