{{-- "+" next to "Cerca spesa..." in "Contabilità > Spese" (render hook, see GestionalePanelProvider). --}}
@if (\Livewire\Livewire::current()?->tab === 'expenses')
    <button type="button" wire:click="mountAction('createExpense')" class="gest-add-square" title="Crea nuova spesa" aria-label="Crea nuova spesa">
        <x-filament::icon icon="heroicon-m-plus" class="gest-icon" />
    </button>
@endif
