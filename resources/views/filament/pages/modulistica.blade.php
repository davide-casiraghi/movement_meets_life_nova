<x-filament-panels::page>
    <div class="gest-forms">
        <div class="gest-underline-tabs" role="tablist">
            <button type="button" role="tab" wire:click="$set('tab', 'mine')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'mine'])>
                I miei moduli <span class="gest-tab-count">{{ $this->myTemplatesCount() }}</span>
            </button>
            <button type="button" role="tab" wire:click="$set('tab', 'library')" @class(['gest-underline-tab', 'gest-underline-tab-active' => $tab === 'library'])>
                Libreria Standard <span class="gest-tab-count">{{ count(config('gestionale.form_library')) }}</span>
            </button>
        </div>

        @if ($tab === 'library')
            <div x-data="{ open: localStorage.getItem('gest-library-tip') !== 'hidden' }" x-show="open" x-cloak class="gest-info-banner">
                <span>I moduli della libreria si usano subito. Per modificarne uno, «Duplica» crea la tua copia.</span>
                <button type="button" class="gest-info-banner-close" x-on:click="open = false; localStorage.setItem('gest-library-tip', 'hidden')">Ho capito</button>
            </div>
        @endif

        <div wire:key="forms-table-{{ $tab }}">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
