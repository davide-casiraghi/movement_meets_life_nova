{{-- "Documento salvato!": open the PDF, send it, or go back to the accounting. --}}
<div class="gest-saved-choices">
    @if ($proforma)
        <a href="{{ \App\Filament\Support\ProformaActions::pdfUrl($proforma) }}" target="_blank" rel="noopener" class="gest-saved-choice">
            <span class="gest-saved-choice-icon"><x-filament::icon icon="heroicon-s-document-text" class="gest-icon" /></span>
            <span class="gest-saved-choice-text"><strong>Apri PDF</strong><small>Visualizza e stampa il documento</small></span>
            <x-filament::icon icon="heroicon-m-chevron-right" class="gest-icon gest-saved-choice-arrow" />
        </a>
        <button type="button" class="gest-saved-choice" wire:click="replaceMountedAction('{{ $sendAction }}', { record: {{ $proforma->id }} })">
            <span class="gest-saved-choice-icon"><x-filament::icon icon="heroicon-s-envelope" class="gest-icon" /></span>
            <span class="gest-saved-choice-text"><strong>Invia per email</strong><small>Spedisci al paziente</small></span>
            <x-filament::icon icon="heroicon-m-chevron-right" class="gest-icon gest-saved-choice-arrow" />
        </button>
    @endif
    <a href="{{ \App\Filament\Pages\Contabilita::getUrl(['tab' => 'proforma']) }}" class="gest-saved-back">Torna alla contabilità</a>
</div>
