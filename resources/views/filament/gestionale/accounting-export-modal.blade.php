{{-- "Esporta documenti contabili" of Contabilità (App\Filament\Pages\Concerns\ManagesAccountingExports). --}}
@php($presets = $this->exportPresets())
@php($preset = $this->exportPreset())
<x-filament::modal id="export-documents" width="3xl" class="gest-export-modal" :close-by-clicking-away="false">
    <x-slot name="heading">Esporta documenti contabili</x-slot>

    <div class="gest-export">
        <div class="gest-export-tabs" role="tablist">
            <button type="button" role="tab" wire:click="$set('exportTab', 'new')" @class(['is-active' => $exportTab === 'new'])>Nuova richiesta</button>
            <button type="button" role="tab" wire:click="$set('exportTab', 'requests')" @class(['is-active' => $exportTab === 'requests'])>Le mie richieste</button>
        </div>

        @if ($exportTab === 'new')
            <div class="gest-export-body">
                <div>
                    <div class="gest-export-label">Quali documenti vuoi esportare? <span class="gest-export-required">*</span></div>
                    <div class="gest-export-choices">
                        @foreach (\App\Models\AccountingExport::DOCUMENTS as $key => [$label, $description])
                            <label wire:key="export-documents-{{ $key }}" @class(['gest-export-choice', 'is-selected' => $exportDocuments === $key])>
                                <input type="radio" wire:model.live="exportDocuments" value="{{ $key }}">
                                <span>
                                    <span class="gest-export-choice-title">{{ $label }}</span>
                                    <span class="gest-export-choice-text">{{ $description }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="gest-export-section">
                        <span>Periodo</span>
                        <span class="gest-export-line"></span>
                        <span class="gest-export-presets">
                            @foreach ($presets as $key => [$label])
                                <button type="button" wire:click="setExportPeriod('{{ $key }}')" @class(['is-active' => $preset === $key])>{{ $label }}</button>
                            @endforeach
                        </span>
                    </div>
                    <div class="gest-export-dates">
                        <label>
                            <span class="gest-export-label">Data inizio <span class="gest-export-required">*</span></span>
                            <input type="date" wire:model.live="exportStart" required class="gest-export-input">
                            @error('exportStart') <span class="gest-export-error">{{ $message }}</span> @enderror
                        </label>
                        <label>
                            <span class="gest-export-label">Data fine <span class="gest-export-required">*</span></span>
                            <input type="date" wire:model.live="exportEnd" required class="gest-export-input">
                            @error('exportEnd') <span class="gest-export-error">{{ $message }}</span> @enderror
                        </label>
                    </div>
                </div>

                <div>
                    <div class="gest-export-section"><span>Formato</span><span class="gest-export-line"></span></div>
                    <div class="gest-export-formats">
                        @foreach ($this->exportFormats() as $format => $available)
                            @php([$label, $description, $extension] = \App\Models\AccountingExport::FORMATS[$format])
                            <label wire:key="export-format-{{ $exportDocuments }}-{{ $format }}" @class(['gest-export-format', 'is-selected' => $available && $exportFormat === $format, 'is-disabled' => ! $available]) @if (! $available) title="In arrivo" @endif>
                                <input type="radio" wire:model.live="exportFormat" value="{{ $format }}" @disabled(! $available)>
                                <span class="gest-export-format-name">{{ $label }}</span>
                                <span class="gest-export-format-text">{{ $description }}@if (! $available) <em>(in arrivo)</em>@endif</span>
                                <span class="gest-export-format-ext">{{ $extension }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('exportFormat') <span class="gest-export-error">{{ $message }}</span> @enderror
                </div>
            </div>
        @else
            <div class="gest-export-body" @if ($this->exportsPending()) wire:poll.3s @endif>
                @forelse ($this->exports as $export)
                    <div wire:key="export-{{ $export->id }}" class="gest-export-request">
                        <div class="gest-export-request-info">
                            <div class="gest-export-request-title">
                                {{ \App\Models\AccountingExport::DOCUMENTS[$export->documents][0] }} · {{ \App\Models\AccountingExport::FORMATS[$export->format][0] }}
                            </div>
                            <div class="gest-export-request-text">
                                Dal {{ $export->starts_on->format('d-m-Y') }} al {{ $export->ends_on->format('d-m-Y') }}
                                · richiesta il {{ $export->created_at->format('d-m-Y H:i') }}
                            </div>
                        </div>
                        <div class="gest-export-request-status">
                            @if ($export->status === 'pending')
                                <span class="gest-export-badge is-pending"><x-filament::loading-indicator class="h-4 w-4" /> In preparazione</span>
                            @elseif ($export->status === 'empty')
                                <span class="gest-export-badge">Nessun documento nel periodo</span>
                            @elseif ($export->status === 'failed')
                                <span class="gest-export-badge is-failed">Non riuscita: riprova</span>
                            @elseif ($export->isReady())
                                <span class="gest-export-request-count">{{ $export->document_count }} {{ $export->document_count === 1 ? 'documento' : 'documenti' }}</span>
                                <x-filament::button tag="a" size="sm" icon="heroicon-m-arrow-down-tray" :href="route('filament.gestionale.accounting-export', $export)">
                                    Scarica
                                </x-filament::button>
                            @else
                                <span class="gest-export-badge">Scaduta</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="gest-export-empty">Nessuna richiesta negli ultimi {{ \App\Models\AccountingExport::DAYS }} giorni.</div>
                @endforelse
                <div class="gest-export-note">I file restano disponibili per {{ \App\Models\AccountingExport::DAYS }} giorni, poi vengono cancellati.</div>
            </div>
        @endif
    </div>

    <x-slot name="footer">
        <div class="gest-export-footer">
            <x-filament::link tag="button" color="gray" x-on:click="$dispatch('close-modal', { id: 'export-documents' })">{{ $exportTab === 'new' ? 'Annulla' : 'Chiudi' }}</x-filament::link>
            @if ($exportTab === 'new')
                <x-filament::button wire:click="requestExport" wire:loading.attr="disabled" wire:target="requestExport">Invia richiesta</x-filament::button>
            @endif
        </div>
    </x-slot>
</x-filament::modal>
