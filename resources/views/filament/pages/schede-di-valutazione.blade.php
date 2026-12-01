<x-filament-panels::page>
    <div class="gest-forms">
        <div class="gest-underline-tabs" role="tablist">
            <button type="button" role="tab" wire:click="$set('tab', 'mine')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'mine'])>
                Le mie schede <span class="gest-tab-count">{{ $this->mySheetsCount() }}</span>
            </button>
            <button type="button" role="tab" wire:click="$set('tab', 'library')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'library'])>
                Libreria Standard <span class="gest-tab-count">{{ count(config('gestionale.evaluation_library')) }}</span>
            </button>
        </div>

        <div wire:key="sheets-table-{{ $tab }}">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
