<x-filament-panels::page>
    @php($s = $this->getSummary())

    <div class="gest-accounting" x-data="{ hidden: @js(\App\Support\Gestionale\Studio::hideRevenueSummary()) }">
        <div class="gest-accounting-cards">
            <div class="gest-month-card">
                <div class="gest-month-card-title">{{ $s['monthLabel'] }}</div>
                <div class="gest-month-card-amount" x-text="hidden ? '•••• €' : @js($this->money($s['month']))">{{ $this->money($s['month']) }}</div>
                <div class="gest-month-card-note">(Mese corrente)</div>
            </div>

            <div class="gest-info-card">
                <div class="gest-info-card-header">
                    <h2>Informazioni generali</h2>
                    <div class="gest-info-card-tools">
                        <button type="button" class="gest-icon-btn" x-on:click="hidden = ! hidden" x-bind:title="hidden ? 'Mostra importi' : 'Nascondi importi'">
                            <x-filament::icon icon="heroicon-s-eye" class="gest-icon gest-accent" />
                        </button>
                        <select wire:model.live="year" class="gest-select gest-outline-select" aria-label="Anno">
                            @foreach ($this->getYears() as $y)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="gest-outline-btn" disabled title="In arrivo">
                            Statistiche <x-filament::icon icon="heroicon-s-chart-bar" class="gest-icon" />
                        </button>
                    </div>
                </div>

                <div class="gest-info-card-grid">
                    <div>
                        <div class="gest-figure-title">Fatturato</div>
                        <div class="gest-figure-sub">{{ $s['documents'] }} documenti emessi</div>
                        <div class="gest-figure gest-figure-indigo" x-text="hidden ? '•••• €' : @js($this->money($s['turnover']))">{{ $this->money($s['turnover']) }}</div>
                        <div class="gest-figure-sub">Da incassare: {{ $s['toCollect'] }}</div>
                    </div>
                    <div>
                        <div class="gest-figure-title">Incassato</div>
                        <div class="gest-figure-sub">{{ $s['payments'] }} pagamenti</div>
                        <div class="gest-figure gest-figure-green" x-text="hidden ? '•••• €' : @js($this->money($s['collected']))">{{ $this->money($s['collected']) }}</div>
                        <div class="gest-figure-sub">{{ number_format($s['collectedShare'], 1, ',', '.') }}% del fatturato</div>
                    </div>
                    <div>
                        <div class="gest-figure-title">Costi</div>
                        <div class="gest-figure-sub">{{ $s['costItems'] }} {{ $s['costItems'] === 1 ? 'voce' : 'voci' }}</div>
                        <div class="gest-figure gest-figure-red" x-text="hidden ? '•••• €' : @js($this->money($s['costs']))">{{ $this->money($s['costs']) }}</div>
                        <div class="gest-figure-sub">Fatture passive: {{ $s['supplierInvoices'] }} - Extra: {{ $s['expenses'] }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="gest-tabs" role="tablist">
            @foreach (\App\Filament\Pages\Contabilita::TABS as $key => $label)
                <button type="button" role="tab" wire:click="$set('tab', '{{ $key }}')" @class(['gest-tab', 'gest-tab-active' => $tab === $key])>{{ $label }}</button>
            @endforeach
        </div>

        @if ($tab === 'passive')
            <p class="gest-tab-description">Fatture passive sono quelle che ricevi tu dai tuoi fornitori: affitto dello studio, materiali e attrezzature, software, commercialista, corsi e simili. Rappresentano le tue uscite. Con la fatturazione elettronica arrivano tramite lo SdI e vanno conservate per 10 anni.</p>
            <div class="gest-tab-help">{{ $this->supplierInvoicesHelpAction }}</div>
        @endif

        @if ($tab === 'unpaid_sessions')
            @include('filament.gestionale.unpaid-sessions')
        @elseif ($tab === 'taxes')
            @include('filament.gestionale.taxes')
        @elseif ($this->hasTable())
            <div wire:key="accounting-table-{{ $tab }}" @class(['gest-expenses' => $tab === 'expenses'])>
                {{ $this->table }}
            </div>
        @else
            <div class="gest-wip-box">
                <x-filament::icon icon="heroicon-o-wrench-screwdriver" class="gest-wip-icon" />
                <div class="gest-wip-title">Work in progress</div>
                <div class="gest-wip-text">La sezione "{{ \App\Filament\Pages\Contabilita::TABS[$tab] }}" non è ancora disponibile.</div>
            </div>
        @endif
    </div>

    @include('filament.gestionale.accounting-export-modal')
</x-filament-panels::page>
