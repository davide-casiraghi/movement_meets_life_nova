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
            <div class="gest-pa-tools" x-data="{ reminder: false }">
                <a href="{{ \App\Filament\Pages\Calendario::getUrl() }}" class="gest-pa-tool" title="Vai al calendario">
                    <x-filament::icon icon="heroicon-s-calendar-days" class="gest-icon" /> Calendario
                </a>
                <button type="button" class="gest-pa-tool" title="Invia recap appuntamenti via WhatsApp" x-on:click="reminder = true">
                    @include('filament.gestionale.whatsapp-icon') Reminder
                </button>
                @if ($hasAppointments)
                    <a href="{{ $this->printAppointmentsUrl() }}" target="_blank" rel="noopener" class="gest-pa-tool" title="Stampa appuntamenti">
                        <x-filament::icon icon="heroicon-s-printer" class="gest-icon" /> Stampa
                    </a>
                @else
                    <span class="gest-pa-tool gest-pa-tool-off" title="Stampa appuntamenti" aria-disabled="true">
                        <x-filament::icon icon="heroicon-s-printer" class="gest-icon" /> Stampa
                    </span>
                @endif

                {{-- "Reminder appuntamenti" --}}
                <div class="gest-pa-dialog-backdrop" x-show="reminder" x-cloak x-on:keydown.escape.window="reminder = false">
                    <div class="gest-pa-reminder" role="dialog" aria-modal="true" aria-labelledby="gest-reminder-title" x-on:click.outside="reminder = false">
                        <div class="gest-pa-reminder-head">
                            <h2 id="gest-reminder-title">Reminder appuntamenti</h2>
                            @include('filament.gestionale.whatsapp-icon', ['class' => 'gest-pa-wa'])
                        </div>
                        @if (! $this->whatsappNumber())
                            <p class="gest-pa-reminder-note">Il paziente non ha un numero di cellulare: aggiungilo in «Modifica» per inviare il reminder.</p>
                        @endif
                        @foreach (['next' => 'Invia prossimi appuntamenti', 'all' => 'Invia tutti gli appuntamenti'] as $which => $label)
                            @php($url = $this->reminderUrl($which))
                            @if ($url)
                                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="gest-pa-reminder-option" wire:click="logReminder('{{ $which }}')" x-on:click="reminder = false">
                                    {{ $label }} <x-filament::icon icon="heroicon-m-arrow-right" class="gest-icon" />
                                </a>
                            @else
                                <span class="gest-pa-reminder-option gest-pa-reminder-option-off" aria-disabled="true">
                                    {{ $label }} <small>{{ $this->whatsappNumber() ? 'nessun appuntamento' : '' }}</small>
                                </span>
                            @endif
                        @endforeach
                        <div class="gest-pa-reminder-foot">
                            <button type="button" x-on:click="reminder = false">Chiudi</button>
                        </div>
                    </div>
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
