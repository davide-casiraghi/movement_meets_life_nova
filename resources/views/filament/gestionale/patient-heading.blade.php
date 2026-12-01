{{-- Heading of the patient page (inside the page <h1>): "Paziente", status, labels; the name with its warning. --}}
<span class="gest-patient-eyebrow">
    Paziente

    <span class="gest-patient-pill-wrap" x-data="{ open: false }" x-on:click.outside="open = false">
        <button type="button" x-on:click="open = ! open" @class(['gest-patient-status', 'gest-patient-status-archived' => $patient->trashed()]) aria-haspopup="true" x-bind:aria-expanded="open">
            {{ $patient->trashed() ? 'Archiviato' : 'In carico' }}
            <x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-xs" />
        </button>
        <span class="gest-patient-pill-menu" x-show="open" x-cloak>
            @if ($patient->trashed())
                <button type="button" x-on:click="open = false; $wire.mountAction('restorePatient')">In carico</button>
                <button type="button" class="gest-patient-pill-current" disabled>✓ Archiviato</button>
            @else
                <button type="button" class="gest-patient-pill-current" disabled>✓ In carico</button>
                <button type="button" x-on:click="open = false; $wire.mountAction('archivePatient')">Archiviato</button>
            @endif
        </span>
    </span>

    <span class="gest-patient-pill-wrap" x-data="{ open: false }" x-on:click.outside="open = false">
        <button type="button" class="gest-patient-tags" x-on:click="open = ! open" aria-haspopup="true" x-bind:aria-expanded="open">
            <x-filament::icon icon="heroicon-o-tag" class="gest-icon-xs" /> 0 etichette
            <x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-xs" />
        </button>
        <span class="gest-patient-pill-menu gest-patient-pill-note" x-show="open" x-cloak>Le etichette saranno disponibili a breve.</span>
    </span>
</span>
<span class="gest-patient-name">
    {{ $patient->full_name }}
    @if ($missing)
        <span class="gest-patient-warning" title="Per la fattura mancano: {{ implode(', ', $missing) }}" aria-label="Per la fattura mancano: {{ implode(', ', $missing) }}">
            <x-filament::icon icon="heroicon-s-exclamation-triangle" class="gest-icon" />
        </span>
    @endif
</span>
