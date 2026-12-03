{{-- Top bar of the template editor: back link and "Salva" (saved by the editor component). --}}
<div class="gest-editor-topbar">
    <a href="{{ $backUrl }}" class="gest-editor-back">
        <x-filament::icon icon="heroicon-o-arrow-left" class="gest-icon" /> {{ $backLabel ?? 'Torna alla modulistica' }}
    </a>
    <span class="gest-editor-save">
        @if ($savedLabel ?? null)
            <span class="gest-editor-saved">{{ $savedLabel }}</span>
        @endif
        @if ($saveAction ?? null)
            {{-- A page that saves by itself (not through the editor component). --}}
            <x-filament::button x-data wire:click="{{ $saveAction }}" wire:loading.attr="disabled" wire:target="{{ $saveAction }}" x-on:keydown.window.prevent.meta.s="$wire.{{ $saveAction }}()" x-on:keydown.window.prevent.ctrl.s="$wire.{{ $saveAction }}()">Salva</x-filament::button>
        @else
            <x-filament::button x-data x-on:click="$dispatch('gest-editor-save')" wire:loading.attr="disabled" wire:target="save">Salva</x-filament::button>
        @endif
    </span>
</div>
