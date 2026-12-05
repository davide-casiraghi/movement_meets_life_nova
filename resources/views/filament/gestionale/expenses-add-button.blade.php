{{-- "+" next to the search in "Contabilità > Spese", "> Fatture Passive" and "> Proforma" (render hook, see GestionalePanelProvider). --}}
@php($tab = \Livewire\Livewire::current()?->tab)
@if ($tab === 'expenses')
    <button type="button" wire:click="mountAction('createExpense')" class="gest-add-square" title="Crea nuova spesa" aria-label="Crea nuova spesa">
        <x-filament::icon icon="heroicon-m-plus" class="gest-icon" />
    </button>
@elseif ($tab === 'passive')
    <button type="button" wire:click="mountAction('createSupplierInvoice')" class="gest-add-square" title="Carica fattura passiva" aria-label="Carica fattura passiva">
        <x-filament::icon icon="heroicon-m-plus" class="gest-icon" />
    </button>
@elseif ($tab === 'proforma')
    <a href="{{ \App\Filament\Resources\Invoices\InvoiceResource::getUrl('create-proforma') }}" class="gest-add-square" title="Nuovo proforma" aria-label="Nuovo proforma">
        <x-filament::icon icon="heroicon-m-plus" class="gest-icon" />
    </a>
@endif
