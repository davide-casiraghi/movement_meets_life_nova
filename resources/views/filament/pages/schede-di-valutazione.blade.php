<x-filament-panels::page>
    <div class="gest-forms">
        <div class="gest-underline-tabs" role="tablist">
            <button type="button" role="tab" wire:click="$set('tab', 'mine')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'mine'])>
                Le mie schede <span class="gest-tab-count">{{ $this->mySheetsCount() }}</span>
            </button>
            <button type="button" role="tab" wire:click="$set('tab', 'library')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'library'])>
                Scale di valutazione <span class="gest-tab-count">{{ $this->librarySheetsCount() }}</span>
            </button>
            <button type="button" role="tab" wire:click="$set('tab', 'orthopedic')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'orthopedic'])>
                Test ortopedici
            </button>
        </div>

        @if ($tab === 'orthopedic')
            {{-- The orthopedic tests are a Google Sheets: opened in another window. --}}
            <div class="gest-link-box" wire:key="sheets-orthopedic">
                <x-filament::icon icon="heroicon-o-table-cells" class="gest-wip-icon" />
                <div class="gest-wip-title">Test ortopedici</div>
                <a href="{{ \App\Filament\Pages\SchedeDiValutazione::ORTHOPEDIC_TESTS_URL }}" target="_blank" rel="noopener noreferrer" class="gest-link-box-btn">
                    Apri i test ortopedici
                    <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="gest-icon" />
                </a>
            </div>
        @else
            <div wire:key="sheets-table-{{ $tab }}">
                {{ $this->table }}
            </div>
        @endif
    </div>
</x-filament-panels::page>
