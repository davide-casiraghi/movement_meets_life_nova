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

    {{-- Etichette paziente (ManagesLabels): only for who can see them ($labels null: no). --}}
    @if ($labels !== null)
        <span class="gest-patient-pill-wrap" x-data="{
                open: false, menu: false, name: '',
                add() { const name = this.name.trim(); if (! name) return; $wire.addLabel(name).then(() => { this.name = ''; this.$refs.input.focus(); }); },
            }" x-on:click.outside="open = false; menu = false" x-on:keydown.escape="open = false; menu = false">
            <button type="button" class="gest-patient-tags" x-on:click="open = ! open; if (open) $nextTick(() => $refs.input.focus())" aria-haspopup="true" x-bind:aria-expanded="open">
                <x-filament::icon icon="heroicon-o-tag" class="gest-icon-xs" /> {{ $labels->count() === 1 ? '1 etichetta' : $labels->count().' etichette' }}
                <x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-xs" />
            </button>
            <span class="gest-labels-pop" x-show="open" x-cloak>
                <span class="gest-labels-head">
                    <span class="gest-labels-title">Etichette paziente</span>
                    <span class="gest-labels-more">
                        <button type="button" class="gest-labels-kebab" x-on:click="menu = ! menu" aria-label="Altre azioni" x-bind:aria-expanded="menu">
                            <x-filament::icon icon="heroicon-m-ellipsis-vertical" class="gest-icon" />
                        </button>
                        <span class="gest-labels-menu" x-show="menu" x-cloak>
                            <a href="{{ \App\Filament\Resources\Labels\LabelResource::getUrl('index', ['paziente' => $patient->getKey()]) }}">Gestisci etichette</a>
                        </span>
                    </span>
                </span>
                <span class="gest-labels-list">
                    @forelse ($labels as $label)
                        <span class="gest-label-chip" wire:key="patient-label-{{ $label->getKey() }}">
                            {{ $label->name }}
                            <button type="button" x-on:click="$wire.removeLabel({{ $label->getKey() }})" aria-label="Togli l’etichetta {{ $label->name }}">
                                <x-filament::icon icon="heroicon-m-x-mark" class="gest-icon-xs" />
                            </button>
                        </span>
                    @empty
                        <span class="gest-labels-empty">Nessuna etichetta assegnata.</span>
                    @endforelse
                </span>
                <span class="gest-labels-add">
                    <input type="text" x-ref="input" x-model="name" x-on:keydown.enter.prevent="add()" maxlength="60" list="gest-labels-suggestions-{{ $patient->getKey() }}" placeholder="Nuova etichetta..." aria-label="Nuova etichetta" autocomplete="off">
                    <datalist id="gest-labels-suggestions-{{ $patient->getKey() }}">
                        @foreach ($suggestions as $suggestion)
                            <option value="{{ $suggestion }}"></option>
                        @endforeach
                    </datalist>
                    <button type="button" x-on:click="add()" x-bind:disabled="! name.trim()" aria-label="Aggiungi etichetta">
                        <x-filament::icon icon="heroicon-m-plus" class="gest-icon" />
                    </button>
                </span>
            </span>
        </span>
    @endif
</span>
<span class="gest-patient-name">
    {{ $patient->full_name }}
    {{-- One warning for what is missing: the required consents, the data for the invoice (one line each). --}}
    @php($warnings = array_filter([
        $missingConsents ? 'Consensi obbligatori mancanti' : null,
        $missing ? 'Per la fattura mancano: '.implode(', ', $missing) : null,
    ]))
    @if ($warnings)
        {{-- Own tooltip (data-tip, theme.blade.php): the native one of "title" comes late or not at all. --}}
        <span class="gest-patient-warning" tabindex="0" data-tip="{{ implode("\n", $warnings) }}" aria-label="{{ implode('. ', $warnings) }}">
            <x-filament::icon icon="heroicon-s-exclamation-triangle" class="gest-icon" />
        </span>
    @endif
</span>
