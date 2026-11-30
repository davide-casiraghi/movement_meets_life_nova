{{-- Empty "I miei moduli". --}}
<div class="gest-empty-forms">
    <div class="gest-empty-forms-icon">
        <x-filament::icon icon="heroicon-s-document-text" class="gest-icon" />
    </div>
    <h3>Ancora nessun modulo tuo</h3>
    <p>I moduli che crei o duplichi compaiono qui. Intanto usa quelli della Libreria Standard.</p>
    <div class="gest-empty-forms-actions">
        <x-filament::button color="gray" outlined wire:click="$set('tab', 'library')">Vai alla libreria</x-filament::button>
        <x-filament::button tag="a" :href="\App\Filament\Resources\FormTemplates\FormTemplateResource::getUrl('create')">Nuovo modulo</x-filament::button>
    </div>
</div>
