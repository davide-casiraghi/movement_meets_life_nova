{{-- Empty "Proforma" list. --}}
<div class="gest-empty-expenses">
    <h3>Non abbiamo trovato nessun documento</h3>
    @include('filament.gestionale.empty-illustration')
    <p>Crea il tuo primo proforma 😊</p>
    <x-filament::button tag="a" :href="\App\Filament\Resources\Invoices\InvoiceResource::getUrl('create-proforma')">Crea nuovo documento</x-filament::button>
</div>
