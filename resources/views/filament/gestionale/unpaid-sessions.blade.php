{{-- "Sedute da saldare" of the Contabilità: patients with sessions not paid yet, each one with its sessions. --}}
@php($list = $this->unpaidPatients())
@php($timezone = config('gestionale.timezone'))

<div class="gest-unpaid" x-data="{ sortOpen: false }">
    <div class="gest-unpaid-head">
        <span>Nome</span>
        <span>Da saldare</span>
        <span class="gest-unpaid-sort">
            <button type="button" class="gest-unpaid-filter" title="Ordina" aria-label="Ordina" x-on:click="sortOpen = ! sortOpen">
                <x-filament::icon icon="heroicon-s-funnel" class="gest-icon" />
            </button>
            <div class="gest-unpaid-sort-menu" x-show="sortOpen" x-cloak x-on:click.outside="sortOpen = false">
                <label for="gest-unpaid-sort">Ordina per</label>
                <select id="gest-unpaid-sort" wire:model.live="unpaidSort" x-on:change="sortOpen = false">
                    <option value="count">Num. appuntamenti da saldare</option>
                    <option value="total">Totale da saldare</option>
                </select>
            </div>
        </span>
    </div>

    @forelse ($list['rows'] as $row)
        @php($patient = $row['patient'])
        @php($open = in_array($patient->id, $openPatients, true))
        <div class="gest-unpaid-patient" wire:key="unpaid-{{ $patient->id }}">
            <div class="gest-unpaid-row">
                <span class="gest-unpaid-name">
                    <x-filament::icon icon="heroicon-s-folder" class="gest-icon" />
                    {{ $patient->full_name }}
                </span>
                <span class="gest-unpaid-amount">
                    {{ $this->money($row['amount']) }}
                    <small>({{ $row['sessions'] }} {{ $row['sessions'] === 1 ? 'seduta' : 'sedute' }})</small>
                </span>
                <span class="gest-unpaid-toggle-cell">
                    <button type="button" wire:click="togglePatient({{ $patient->id }})" @class(['gest-unpaid-toggle', 'gest-unpaid-toggle-open' => $open]) aria-expanded="{{ $open ? 'true' : 'false' }}">
                        {{ $open ? 'Nascondi' : 'Mostra' }}
                        <x-filament::icon :icon="$open ? 'heroicon-m-chevron-up' : 'heroicon-m-chevron-down'" class="gest-icon-xs" />
                    </button>
                </span>
            </div>

            @if ($open)
                <div class="gest-unpaid-sessions">
                    <label class="gest-unpaid-only">
                        <input type="checkbox" @checked(! in_array($patient->id, $allSessionsOf, true)) wire:click="toggleAllSessions({{ $patient->id }})">
                        Appuntamenti non pagati
                    </label>

                    @forelse ($this->patientSessions($patient->id) as $session)
                        @php($start = $session->starts_at->setTimezone($timezone)->locale('it'))
                        <div class="gest-unpaid-session" wire:key="session-{{ $session->id }}">
                            <div>
                                <div class="gest-unpaid-session-title">{{ $session->title }}</div>
                                <div class="gest-unpaid-session-date">{{ $start->format('j') }} {{ ucfirst($start->translatedFormat('M')) }} {{ $start->format('Y') }}, {{ $start->format('H:i') }} - {{ $session->ends_at->setTimezone($timezone)->format('H:i') }}</div>
                            </div>
                            <label class="gest-unpaid-paid">
                                Pagato
                                <select wire:change="setPaid({{ $session->id }}, $event.target.value === '1')">
                                    <option value="0" @selected(! $session->paid)>No</option>
                                    <option value="1" @selected($session->paid)>Sì</option>
                                </select>
                            </label>
                            <div class="gest-unpaid-price">Prezzo <strong>{{ $this->money((float) $session->price) }}</strong></div>
                        </div>
                    @empty
                        <div class="gest-unpaid-session gest-unpaid-none">Nessuna seduta da saldare.</div>
                    @endforelse
                </div>
            @endif
        </div>
    @empty
        <div class="gest-unpaid-empty">
            <x-filament::icon icon="heroicon-o-check-circle" class="gest-unpaid-empty-icon" />
            <div class="gest-unpaid-empty-title">Nessuna seduta da saldare</div>
            <div>Tutte le sedute passate con un prezzo sono state pagate.</div>
        </div>
    @endforelse

    <div class="gest-unpaid-footer">
        <label>
            Per pagina
            <select wire:model.live="unpaidPerPage">
                @foreach (\App\Filament\Pages\Contabilita::UNPAID_PER_PAGE as $size)
                    <option value="{{ $size }}">{{ $size }}</option>
                @endforeach
            </select>
        </label>
        <nav class="gest-unpaid-pages" aria-label="Pagine">
            <button type="button" wire:click="$set('unpaidPage', 1)" @disabled($unpaidPage <= 1) aria-label="Prima pagina">«</button>
            <button type="button" wire:click="$set('unpaidPage', {{ $unpaidPage - 1 }})" @disabled($unpaidPage <= 1)>Indietro</button>
            @for ($page = 1; $page <= $list['pages']; $page++)
                <button type="button" wire:click="$set('unpaidPage', {{ $page }})" @class(['gest-unpaid-page-current' => $page === $unpaidPage]) @if ($page === $unpaidPage) aria-current="page" @endif>{{ $page }}</button>
            @endfor
            <button type="button" wire:click="$set('unpaidPage', {{ $unpaidPage + 1 }})" @disabled($unpaidPage >= $list['pages'])>Avanti</button>
            <button type="button" wire:click="$set('unpaidPage', {{ $list['pages'] }})" @disabled($unpaidPage >= $list['pages']) aria-label="Ultima pagina">»</button>
        </nav>
    </div>
</div>
