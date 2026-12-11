{{-- "Appuntamenti" tab of the patient page: appointments and packages (Concerns\ManagesAppointmentsTab). --}}
@php($timezone = config('gestionale.timezone'))
@php($packages = $this->sessionPackages())

<div class="gest-pa">
    <div class="gest-pa-bar">
        <div class="gest-pa-switch" role="tablist">
            <button type="button" role="tab" wire:click="$set('appointmentsTab', 'appointments')" @class(['gest-pa-switch-on' => $this->appointmentsTab === 'appointments'])>Appuntamenti</button>
            <button type="button" role="tab" wire:click="$set('appointmentsTab', 'packages')" @class(['gest-pa-switch-on' => $this->appointmentsTab === 'packages'])>
                Pacchetti <span class="gest-pa-count">{{ $packages->count() }}</span>
            </button>
        </div>

        @if ($this->appointmentsTab === 'appointments')
            @php($hasAppointments = $this->upcomingAppointments()->isNotEmpty() || $this->pastAppointments()->isNotEmpty())
            @php($patient = $this->getRecord())
            <div class="gest-pa-tools-wrap">
            <div class="gest-pa-tools" x-data="{
                    reminder: false, which: 'next', message: '', subject: '', empty: false, loading: false, sending: null,
                    max: {{ \App\Filament\Resources\Patients\Pages\ViewPatient::REMINDER_MESSAGE_MAX }},
                    async load(which) {
                        this.which = which;
                        this.loading = true;
                        const proposed = await $wire.appointmentsReminderMessage(which);
                        this.loading = false;
                        this.empty = ! proposed;
                        this.message = proposed ? proposed.message : '';
                        this.subject = proposed ? proposed.subject : '';
                    },
                    open() { this.reminder = true; this.load(this.which); },
                    get ready() { return ! this.loading && this.message.trim() !== '' && this.message.length <= this.max; },
                    async send(channel) {
                        if (this.sending || ! this.ready || (channel === 'email' && this.subject.trim() === '')) { return; }
                        this.sending = channel;
                        // WhatsApp: the tab is opened now (a tab opened after the answer would be blocked).
                        const tab = channel === 'whatsapp' ? window.open('', '_blank') : null;
                        const url = await $wire.sendAppointmentsReminder(this.which, channel, this.message, channel === 'email' ? this.subject : null);
                        this.sending = null;
                        if (tab) { url ? (tab.location.href = url) : tab.close(); }
                        if (url !== null) { this.reminder = false; }
                    },
                }">
                <button type="button" class="gest-pa-tool" title="Invia il riepilogo degli appuntamenti per WhatsApp o email" x-on:click="open()">
                    <x-filament::icon icon="heroicon-c-arrow-up-right" class="gest-icon" /> Riepilogo appuntamenti
                </button>
                @if ($hasAppointments)
                    <a href="{{ $this->printAppointmentsUrl() }}" target="_blank" rel="noopener" class="gest-pa-tool" title="Stampa appuntamenti">
                        <x-filament::icon icon="heroicon-c-printer" class="gest-icon" /> Stampa
                    </a>
                @else
                    <span class="gest-pa-tool gest-pa-tool-off" title="Stampa appuntamenti" aria-disabled="true">
                        <x-filament::icon icon="heroicon-c-printer" class="gest-icon" /> Stampa
                    </span>
                @endif

                {{-- "Reminder appuntamenti": the recap, editable, sent by WhatsApp or email. --}}
                <div class="gest-pa-dialog-backdrop" x-show="reminder" x-cloak x-on:keydown.escape.window="if (! sending) reminder = false">
                    <div class="gest-dy-confirm gest-dy-send" role="dialog" aria-modal="true" aria-labelledby="gest-reminder-title" x-on:click.outside="if (! sending) reminder = false">
                        <h2 id="gest-reminder-title">Reminder appuntamenti</h2>
                        <div class="gest-pa-switch gest-pa-reminder-which" role="tablist">
                            <button type="button" role="tab" x-on:click="load('next')" x-bind:class="which === 'next' && 'gest-pa-switch-on'" x-bind:disabled="loading || sending">Prossimi appuntamenti</button>
                            <button type="button" role="tab" x-on:click="load('all')" x-bind:class="which === 'all' && 'gest-pa-switch-on'" x-bind:disabled="loading || sending">Tutti gli appuntamenti</button>
                        </div>
                        <p class="gest-dy-send-loading" x-show="loading" x-cloak><x-filament::loading-indicator class="gest-icon-sm" /> Preparo il messaggio…</p>
                        <p class="gest-pa-reminder-note" x-show="! loading && empty" x-cloak x-text="which === 'next' ? 'Il paziente non ha prossimi appuntamenti.' : 'Il paziente non ha appuntamenti.'"></p>
                        <div class="gest-dy-send-message" x-show="! loading && ! empty" x-cloak>
                            <label class="gest-dy-send-field">Oggetto (solo per l’email)
                                <input type="text" x-model="subject" maxlength="{{ \App\Filament\Resources\Patients\Pages\ViewPatient::REMINDER_SUBJECT_MAX }}">
                            </label>
                            <label class="gest-dy-send-field">Messaggio
                                <textarea rows="9" x-model="message"></textarea>
                            </label>
                            <small class="gest-dy-send-count" x-bind:class="message.length > max && 'gest-dy-send-over'" x-text="message.length + ' / ' + max"></small>
                        </div>
                        <div class="gest-dy-confirm-buttons gest-pa-reminder-buttons">
                            <button type="button" class="gest-dy-confirm-cancel" x-on:click="reminder = false" x-bind:disabled="sending">Annulla</button>
                            <button type="button" class="gest-dy-send-btn" x-on:click="send('email')" x-bind:disabled="sending || ! ready || subject.trim() === ''" @disabled(blank($patient->email))
                                    title="{{ filled($patient->email) ? 'A '.$patient->email : 'Il paziente non ha un indirizzo email' }}">
                                <x-filament::loading-indicator class="gest-icon-sm" x-show="sending === 'email'" x-cloak />
                                <x-filament::icon icon="heroicon-o-envelope" class="gest-icon-sm" x-show="sending !== 'email'" /> Invia per email
                            </button>
                            <button type="button" class="gest-dy-send-btn gest-dy-send-btn-whatsapp" x-on:click="send('whatsapp')" x-bind:disabled="sending || ! ready" @disabled($patient->whatsappNumber() === null)
                                    title="{{ $patient->whatsappNumber() ? 'Al '.$patient->mobile.': il messaggio lo invii tu dalla chat' : 'Il paziente non ha un cellulare valido' }}">
                                <x-filament::loading-indicator class="gest-icon-sm" x-show="sending === 'whatsapp'" x-cloak />
                                <span x-show="sending !== 'whatsapp'">@include('filament.gestionale.whatsapp-icon')</span> Invia su WhatsApp
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Automatic reminders by email, about a day before each appointment (gestionale:send-appointment-reminders). --}}
            @php($canEdit = auth()->user()->can('update', $patient))
            @php($hasConsent = $patient->hasConsent(\App\Models\ConsentType::APPOINTMENT_REMINDERS))
            @php($canTurnOn = $patient->canGetReminders() && $hasConsent)
            @php($whatsappOn = \App\Services\Gestionale\WhatsAppCloud::configured($patient->remindsRepresentative()))
            {{-- A minor or a patient with a legal representative: the reminders go to the representative. --}}
            @php($reminderTo = $patient->reminderContact($patient->reminder_channel ?: 'email'))
            <div class="gest-pa-auto-reminder-row">
            <span class="gest-heading-info-icon" tabindex="0" role="img" aria-label="{{ implode(' ', \App\Console\Commands\SendAppointmentReminders::INFO) }}"
                  x-data x-tooltip="{ content: @js(\App\Console\Commands\SendAppointmentReminders::infoHtml()), allowHTML: true, theme: $store.theme, placement: 'bottom-end' }">
                <x-filament::icon icon="heroicon-o-information-circle" class="gest-icon" />
            </span>
            <label @class(['gest-pa-auto-reminder', 'gest-pa-auto-reminder-off' => ! $canEdit || (! $canTurnOn && ! $patient->auto_reminders)])
                   title="{{ ! $hasConsent ? 'Serve il consenso «Promemoria appuntamenti» del paziente' : ($patient->canGetReminders() ? ($reminderTo['representative'] ? 'I reminder vanno al rappresentante legale, '.$reminderTo['name'] : '') : ('Serve '.($patient->reminder_channel === 'whatsapp' ? 'il cellulare' : 'l’indirizzo email').($patient->remindsRepresentative() ? ' del rappresentante legale' : ' del paziente'))) }}">
                <input type="checkbox" @checked($patient->auto_reminders) @disabled(! $canEdit || (! $canTurnOn && ! $patient->auto_reminders))
                       wire:change="setAutoReminders($event.target.checked)" wire:loading.attr="disabled" wire:target="setAutoReminders">
                Attiva reminder automatici un giorno prima
                @if ($reminderTo['representative'] ?? false)<small>(li riceve {{ $reminderTo['name'] }}, {{ $reminderTo['role'] }})</small>@endif
            </label>
            <select class="gest-pa-reminder-channel" aria-label="Canale dei reminder automatici" @disabled(! $canEdit)
                    wire:change="setReminderChannel($event.target.value)" wire:loading.attr="disabled" wire:target="setReminderChannel">
                <option value="email" @selected($patient->reminder_channel !== 'whatsapp')>Email</option>
                <option value="whatsapp" @selected($patient->reminder_channel === 'whatsapp') @disabled(! $whatsappOn && $patient->reminder_channel !== 'whatsapp')>WhatsApp{{ $whatsappOn ? '' : ' (da attivare)' }}</option>
            </select>
            </div>
            </div>
        @endif
    </div>

    @if ($this->appointmentsTab === 'appointments')
        @php($upcoming = $this->upcomingAppointments())
        @php($past = $this->pastAppointments())

        <section class="gest-pa-card">
            <header class="gest-pa-card-head">
                <h3>Prossimi appuntamenti <span class="gest-pa-count">{{ $upcoming->count() }}</span></h3>
            </header>
            @forelse ($upcoming as $appointment)
                @include('filament.gestionale.patient-appointment-row', ['appointment' => $appointment, 'past' => false])
            @empty
                <p class="gest-pa-empty">Nessun appuntamento in programma</p>
            @endforelse
        </section>

        <section class="gest-pa-card">
            <header class="gest-pa-card-head">
                <h3>Appuntamenti passati <span class="gest-pa-count">{{ $past->count() }}</span></h3>
                <span class="gest-pa-unpaid" title="Sedute passate con un prezzo, non ancora pagate. Le trovi anche in Contabilità › Sedute da saldare.">
                    {{ $this->unpaidSessionsCount() }} {{ $this->unpaidSessionsCount() === 1 ? 'seduta' : 'sedute' }} da pagare
                    <x-filament::icon icon="heroicon-s-information-circle" class="gest-icon-xs" />
                </span>
            </header>
            @forelse ($past as $appointment)
                @include('filament.gestionale.patient-appointment-row', ['appointment' => $appointment, 'past' => true])
            @empty
                <p class="gest-pa-empty">Nessun appuntamento passato</p>
            @endforelse
        </section>
    @else
        <section class="gest-pa-card gest-pa-packages">
            <header class="gest-pa-card-head gest-pa-packages-head">
                <h3>Pacchetti di sedute</h3>
                @can('create', \App\Models\SessionPackage::class)
                    <x-filament::button wire:click="openPackage" icon="heroicon-m-plus" size="sm">Nuovo pacchetto</x-filament::button>
                @endcan
            </header>

            @forelse ($packages as $package)
                @include('filament.gestionale.patient-package', ['package' => $package])
            @empty
                <div class="gest-pa-package-empty">
                    <strong>Nessun pacchetto per questo paziente</strong>
                    <p>Un pacchetto raccoglie le sedute concordate con il paziente e mostra quante ne restano da programmare e quali sono pagate.</p>
                </div>
            @endforelse
        </section>
    @endif

    @if ($this->packageStep)
        @include('filament.gestionale.patient-package-dialog')
    @endif
</div>
