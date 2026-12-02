{{-- Empty "Le mie schede". --}}
<div class="gest-empty-forms">
    <div class="gest-empty-forms-icon">
        <x-filament::icon icon="heroicon-s-clipboard-document-list" class="gest-icon" />
    </div>
    <h3>Ancora nessuna scheda tua</h3>
    <p>Le schede che crei o duplichi compaiono qui. Intanto guarda le Scale di valutazione.</p>
    <div class="gest-empty-forms-actions">
        <x-filament::button color="gray" outlined wire:click="$set('tab', 'library')">Vai alle scale di valutazione</x-filament::button>
        <x-filament::button tag="a" :href="\App\Filament\Resources\EvaluationTemplates\EvaluationTemplateResource::getUrl('create')">Nuova scheda</x-filament::button>
    </div>
</div>
