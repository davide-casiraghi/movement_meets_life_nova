{{-- "Testo centrale" of Impostazioni > Personalizzazioni: the "diciture" proposed in a new invoice. --}}
@php($texts = $getLivewire()->getCentralTexts())
<div class="gest-central-texts">
    <div class="gest-central-texts-head">
        <span class="gest-central-texts-label">Testo centrale<sup class="gest-required">*</sup></span>
        <button type="button" class="gest-central-texts-add" wire:click="mountAction('centralText')">Aggiungi</button>
    </div>
    <table class="gest-central-texts-table">
        <thead>
            <tr><th>#</th><th>Nome</th><th>Anteprima testo</th><th class="gest-c">Predefinito</th><th class="gest-c">Azioni</th></tr>
        </thead>
        <tbody>
            @forelse ($texts as $i => $text)
                <tr wire:key="central-text-{{ $i }}">
                    <td>{{ $i + 1 }}</td>
                    <td class="gest-central-texts-name">{{ $text['name'] }}</td>
                    <td class="gest-central-texts-preview">{{ \Illuminate\Support\Str::limit($text['text'], 80) }}</td>
                    <td class="gest-c">
                        @if ($text['default'] ?? false)
                            <x-filament::icon icon="heroicon-s-check-circle" class="gest-central-texts-default" />
                        @else
                            <button type="button" class="gest-central-texts-set" wire:click="setDefaultCentralText({{ $i }})" title="Rendi predefinito">
                                <x-filament::icon icon="heroicon-o-check-circle" class="gest-icon" />
                            </button>
                        @endif
                    </td>
                    <td class="gest-c gest-nowrap">
                        <button type="button" class="gest-central-texts-edit" title="Modifica" wire:click="mountAction('centralText', { index: {{ $i }} })">
                            <x-filament::icon icon="heroicon-s-pencil" class="gest-icon" />
                        </button>
                        <button type="button" class="gest-central-texts-delete" title="Elimina" wire:click="mountAction('deleteCentralText', { index: {{ $i }} })">
                            <x-filament::icon icon="heroicon-s-trash" class="gest-icon" />
                        </button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="gest-central-texts-empty">Nessun testo centrale. Usa "Aggiungi" per crearne uno.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
