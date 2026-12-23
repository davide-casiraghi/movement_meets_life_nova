{{-- Writing a treatment of the diary (new or "Modifica"): Alpine component gestNoteEditor. --}}
@php($date = $note?->treated_on?->format('Y-m-d') ?? now(config('gestionale.timezone'))->format('Y-m-d'))
<div class="gest-dy-editor" wire:key="note-editor-{{ $note?->id ?? 'new' }}"
     x-data="gestNoteEditor(@js($note?->id), @js($date), @js(collect(array_keys(\App\Models\TreatmentNote::FIELDS))->mapWithKeys(fn ($field) => [$field => $note?->fieldHtml($field) ?? ''])))"
     x-on:click.outside="menu = null">
    <div class="gest-dy-editor-head">
        <span class="gest-dy-editor-title">
            <x-filament::icon icon="heroicon-s-pencil" class="gest-icon-xs" /> {{ $note ? 'Modifica' : 'Nuovo trattamento' }}
        </span>
        {{-- Always dd/mm/yyyy (a native date input follows the language of the browser): typed, or
             picked from the calendar of the browser (hidden input, opened by the icon). --}}
        <span class="gest-dy-date" x-data="{
                text: '',
                show() { const [y, m, d] = (this.date || '').split('-'); this.text = y ? `${d}/${m}/${y}` : ''; },
                typed() {
                    const match = this.text.trim().match(/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/);
                    const value = match ? `${match[3]}-${match[2].padStart(2, '0')}-${match[1].padStart(2, '0')}` : '';
                    const check = value && new Date(value + 'T00:00:00');
                    if (check && ! isNaN(check) && check.getDate() === Number(match[1])) { if (value !== this.date) { this.date = value; this.dirty = true; } }
                    this.show();
                },
            }" x-init="show(); $watch('date', () => show())">
            <button type="button" class="gest-dy-date-icon" x-on:click="(() => { try { $refs.picker.showPicker() } catch (e) { $refs.picker.focus() } })()" aria-label="Scegli la data dal calendario">
                <x-filament::icon icon="heroicon-o-calendar" class="gest-icon-xs" />
            </button>
            <input type="text" x-model="text" x-on:change="typed()" x-on:keydown.enter.prevent="typed()" placeholder="gg/mm/aaaa" inputmode="numeric" maxlength="10" aria-label="Data del trattamento (gg/mm/aaaa)">
            <input type="date" x-ref="picker" class="gest-dy-date-picker" x-model="date" x-on:change="dirty = true" tabindex="-1" aria-hidden="true" max="{{ now()->addYear()->format('Y-m-d') }}">
        </span>
        @if ($note)<span class="gest-dy-number">#{{ $note->number }}</span>@endif
        <span class="gest-dy-editor-buttons">
            <span class="gest-dy-error" x-show="error" x-text="error"></span>
            <button type="button" class="gest-dy-cancel" x-on:click="if (! dirty || confirm('Annullare le modifiche non salvate?')) { $wire.cancelNote() }">Annulla</button>
            <x-filament::button size="sm" x-on:click="save()" x-bind:disabled="empty || ! dirty || saving || ! date">Salva</x-filament::button>
        </span>
    </div>
    @error('noteDate') <p class="gest-pkd-error">{{ $message }}</p> @enderror
    @error('noteBody') <p class="gest-pkd-error">{{ $message }}</p> @enderror

    <div class="gest-dy-frame">
        @include('filament.gestionale.patient-diary-toolbar')
        {{-- The sections of the treatment; the toolbar acts on the one being written. --}}
        <div class="gest-dy-sections" wire:ignore>
            @foreach (\App\Models\TreatmentNote::FIELDS as $field => [$label, $hint, $icon])
                <div class="gest-dy-section" data-section="{{ $field }}">
                    <span class="gest-dy-section-label" id="gest-dy-{{ $note?->id ?? 'new' }}-{{ $field }}">@include('filament.gestionale.patient-diary-section-icon', ['icon' => $icon]) {{ $label }}@if ($hint) <small>{{ $hint }}</small>@endif</span>
                    <div data-note-field="{{ $field }}" class="gest-dy-area gest-dy-body" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="gest-dy-{{ $note?->id ?? 'new' }}-{{ $field }}" spellcheck="true" x-on:input="changed()" x-on:keydown.ctrl.s.prevent="save()" x-on:keydown.meta.s.prevent="save()"></div>
                </div>
            @endforeach
        </div>
    </div>
</div>
