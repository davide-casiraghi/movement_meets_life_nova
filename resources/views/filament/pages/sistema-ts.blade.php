<x-filament-panels::page>
    @php($setting = $this->getSetting())

    @if (! $setting)
        <x-filament::empty-state
            icon="heroicon-o-arrow-path"
            heading="Sistema TS non configurato"
            description="Inserisci le credenziali del Sistema Tessera Sanitaria per poter inviare le spese sanitarie dei pazienti."
        >
            <x-slot name="footer">
                <x-filament::button wire:click="mountAction('settings')">Configura Sistema TS</x-filament::button>
            </x-slot>
        </x-filament::empty-state>
    @else
        <div class="gest-ts-status">
            <div class="gest-ts-status-row">
                <x-filament::icon icon="heroicon-s-check-circle" class="gest-ts-ok" />
                <div>
                    <div class="gest-ts-status-title">Credenziali salvate</div>
                    <div class="gest-ts-status-text">
                        Tipo spesa: {{ $setting->expense_type->getLabel() }} · Natura IVA marca da bollo: {{ $setting->stamp_vat_nature->natureLabel() }}
                        · Ultima modifica: {{ $setting->updated_at->setTimezone(config('gestionale.timezone'))->format('d-m-Y H:i') }}
                    </div>
                </div>
            </div>
        </div>

        <x-filament::empty-state
            icon="heroicon-o-wrench-screwdriver"
            heading="Invio delle spese: work in progress"
            description="L'invio delle fatture al Sistema TS non è ancora disponibile."
        />
    @endif
</x-filament-panels::page>
