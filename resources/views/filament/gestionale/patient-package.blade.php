{{-- A package of the "Pacchetti" of the patient page: summary per treatment and its sessions. --}}
@php($candidates = $this->packageCandidates($package))
<article class="gest-pk" wire:key="package-{{ $package->id }}" x-data="{ open: true, view: 'summary', menu: false }">
    <header class="gest-pk-head">
        <div class="gest-pk-title">
            <strong>{{ $package->name }}</strong>
            <span>{{ $package->toSchedule() }} da programmare · {{ $package->used() }} usate di {{ $package->sessions() }}</span>
        </div>
        <div class="gest-pk-tools">
            <span>Creato il {{ $package->created_at->setTimezone(config('gestionale.timezone'))->locale('it')->translatedFormat('j M Y') }}</span>
            <span class="gest-pk-menu-wrap" x-on:click.outside="menu = false">
                <button type="button" class="gest-pk-icon-btn" x-on:click="menu = ! menu" aria-label="Azioni del pacchetto">
                    <x-filament::icon icon="heroicon-m-ellipsis-horizontal" class="gest-icon" />
                </button>
                <span class="gest-pk-menu" x-show="menu" x-cloak>
                    <button type="button" x-on:click="menu = false; $wire.mountAction('deletePackage', { package: {{ $package->id }} })">
                        <x-filament::icon icon="heroicon-o-trash" class="gest-icon" /> Elimina pacchetto
                    </button>
                </span>
            </span>
            <button type="button" class="gest-pk-icon-btn" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="Mostra o nascondi">
                <x-filament::icon icon="heroicon-m-chevron-up" class="gest-icon" x-bind:class="! open && 'gest-pk-flip'" />
            </button>
        </div>
    </header>

    <div x-show="open">
        <nav class="gest-pk-tabs">
            <button type="button" x-on:click="view = 'summary'" x-bind:class="view === 'summary' && 'gest-pk-tab-on'">Riepilogo</button>
            <button type="button" x-on:click="view = 'sessions'" x-bind:class="view === 'sessions' && 'gest-pk-tab-on'">Sedute</button>
        </nav>

        <div x-show="view === 'summary'">
            <div class="gest-pk-legend">
                <span>Sedute per trattamento</span>
                <span class="gest-pk-keys">
                    <span><i class="gest-pk-box gest-pk-used"></i> usata</span>
                    <span><i class="gest-pk-box gest-pk-planned"></i> programmata</span>
                    <span><i class="gest-pk-box"></i> da programmare</span>
                </span>
            </div>
            @foreach ($package->items as $item)
                <div class="gest-pk-item">
                    <strong>{{ $item->service_name }}</strong>
                    <span class="gest-pk-boxes" aria-label="{{ $item->used() }} usate, {{ $item->scheduled() }} programmate, {{ $item->toSchedule() }} da programmare">
                        @for ($i = 0; $i < $item->sessions; $i++)
                            <i @class(['gest-pk-box', 'gest-pk-used' => $i < $item->used(), 'gest-pk-planned' => $i >= $item->used() && $i < $item->used() + $item->scheduled()])></i>
                        @endfor
                    </span>
                    <strong>{{ $item->toSchedule() }} da programmare</strong>
                    <span class="gest-pk-of">di {{ $item->sessions }}</span>
                </div>
            @endforeach
            <div class="gest-pk-total">
                <span>Totale pacchetto</span>
                <span>{{ number_format($package->total(), 2, ',', '.') }} €</span>
            </div>
        </div>

        <div x-show="view === 'sessions'" x-cloak>
            @php($linked = $package->items->flatMap(fn ($item) => $item->appointments)->sortBy('starts_at'))
            @forelse ($linked as $appointment)
                @php($start = $appointment->starts_at->setTimezone(config('gestionale.timezone'))->locale('it'))
                <div class="gest-pk-session" wire:key="pk-session-{{ $appointment->id }}">
                    <span>{{ ucfirst($start->translatedFormat('D j M Y')) }}, {{ $start->format('H:i') }}</span>
                    <span>{{ $appointment->title }}</span>
                    <span @class(['gest-pk-state', 'gest-pk-state-used' => $appointment->starts_at->lte(now())])>{{ $appointment->starts_at->lte(now()) ? 'Usata' : 'Programmata' }}</span>
                    <span @class(['gest-pk-state', 'gest-pk-state-paid' => $appointment->paid])>{{ $appointment->paid ? 'Pagata' : 'Non pagata' }}</span>
                    <button type="button" class="gest-link-btn" wire:click="unlinkAppointment({{ $appointment->id }})">Togli</button>
                </div>
            @empty
                <p class="gest-pk-none">Ancora nessuna seduta: aggiungi qui sotto gli appuntamenti del paziente che fanno parte del pacchetto.</p>
            @endforelse

            @if ($candidates->isNotEmpty())
                <div class="gest-pk-candidates">
                    <span class="gest-pk-candidates-title">Appuntamenti da aggiungere al pacchetto</span>
                    @foreach ($candidates as $appointment)
                        @php($start = $appointment->starts_at->setTimezone(config('gestionale.timezone'))->locale('it'))
                        <div class="gest-pk-session" wire:key="pk-candidate-{{ $package->id }}-{{ $appointment->id }}">
                            <span>{{ ucfirst($start->translatedFormat('D j M Y')) }}, {{ $start->format('H:i') }}</span>
                            <span>{{ $appointment->title }}</span>
                            <span></span><span></span>
                            <button type="button" class="gest-link-btn" wire:click="linkAppointment({{ $package->id }}, {{ $appointment->id }})">Aggiungi</button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</article>
