{{-- Writing a treatment of the diary (new or "Modifica"): Alpine component gestNoteEditor. --}}
@php($date = $note?->treated_on?->format('Y-m-d') ?? now(config('gestionale.timezone'))->format('Y-m-d'))
<div class="gest-dy-editor" wire:key="note-editor-{{ $note?->id ?? 'new' }}"
     x-data="gestNoteEditor(@js($note?->id), @js($date), @js($note ? \App\Support\TemplateHtml::sanitize($note->body) : ''))"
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
            <button type="button" class="gest-dy-date-icon" x-on:click="try { $refs.picker.showPicker() } catch (e) { $refs.picker.focus() }" aria-label="Scegli la data dal calendario">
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
        <div class="gest-dy-toolbar" role="toolbar" aria-label="Formattazione" x-on:mousedown="if ($event.target.closest('button')) $event.preventDefault()">
            <span class="gest-dy-group">
                <button type="button" title="Annulla" x-on:click="exec('undo')"><x-filament::icon icon="heroicon-m-arrow-uturn-left" class="gest-icon" /></button>
                <button type="button" title="Ripeti" x-on:click="exec('redo')"><x-filament::icon icon="heroicon-m-arrow-uturn-right" class="gest-icon" /></button>
            </span>
            <span class="gest-dy-group">
                <select x-model="block" x-on:change="setBlock()" aria-label="Stile del paragrafo">
                    <option value="p">Paragrafo</option>
                    <option value="h1">Titolo 1</option>
                    <option value="h2">Titolo 2</option>
                    <option value="h3">Titolo 3</option>
                </select>
                <select x-model="size" x-on:change="setSize()" aria-label="Dimensione del testo" class="gest-dy-size">
                    @foreach (['12px', '14px', '16px', '18px', '20px', '24px', '28px'] as $size)
                        <option value="{{ $size }}">{{ $size }}</option>
                    @endforeach
                </select>
                <span class="gest-dy-pop">
                    <button type="button" title="Interlinea" x-on:click="menu = menu === 'line' ? null : 'line'"><x-filament::icon icon="heroicon-m-bars-arrow-down" class="gest-icon" /><x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-xs" /></button>
                    <span class="gest-dy-popmenu" x-show="menu === 'line'" x-cloak>
                        @foreach (['1' => 'Singola', '1.15' => '1,15', '1.5' => '1,5', '2' => 'Doppia'] as $value => $label)
                            <button type="button" x-on:click="setLineHeight('{{ $value }}')">{{ $label }}</button>
                        @endforeach
                    </span>
                </span>
            </span>
            <span class="gest-dy-group">
                <button type="button" title="Grassetto" x-on:click="exec('bold')" x-bind:class="active('bold') && 'gest-dy-on'"><b>B</b></button>
                <button type="button" title="Corsivo" x-on:click="exec('italic')" x-bind:class="active('italic') && 'gest-dy-on'"><i>I</i></button>
                <button type="button" title="Sottolineato" x-on:click="exec('underline')" x-bind:class="active('underline') && 'gest-dy-on'"><u>U</u></button>
            </span>
            <span class="gest-dy-group">
                <span class="gest-dy-pop">
                    <button type="button" title="Colore del testo" x-on:click="menu = menu === 'color' ? null : 'color'"><span class="gest-dy-letter">A</span><x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-xs" /></button>
                    <span class="gest-dy-popmenu gest-dy-swatches" x-show="menu === 'color'" x-cloak>
                        @foreach (['#111827', '#4b5563', '#b91c1c', '#c2410c', '#a16207', '#15803d', '#1d4ed8', '#5b21b6'] as $color)
                            <button type="button" style="background: {{ $color }}" title="{{ $color }}" x-on:click="exec('foreColor', '{{ $color }}')"></button>
                        @endforeach
                    </span>
                </span>
                <span class="gest-dy-pop">
                    <button type="button" title="Evidenziatore" x-on:click="menu = menu === 'mark' ? null : 'mark'"><x-filament::icon icon="heroicon-m-pencil" class="gest-icon" /><x-filament::icon icon="heroicon-m-chevron-down" class="gest-icon-xs" /></button>
                    <span class="gest-dy-popmenu gest-dy-swatches" x-show="menu === 'mark'" x-cloak>
                        @foreach (['#fef08a', '#bbf7d0', '#bfdbfe', '#fbcfe8', '#fed7aa'] as $color)
                            <button type="button" style="background: {{ $color }}" title="{{ $color }}" x-on:click="exec('hiliteColor', '{{ $color }}')"></button>
                        @endforeach
                        <button type="button" class="gest-dy-nocolor" title="Nessuno" x-on:click="exec('hiliteColor', 'transparent')">×</button>
                    </span>
                </span>
            </span>
            <span class="gest-dy-group">
                <button type="button" title="Cancella formattazione" x-on:click="clear()"><span class="gest-dy-letter gest-dy-clear">T<sub>x</sub></span></button>
            </span>
            <span class="gest-dy-group">
                <button type="button" title="Elenco puntato" x-on:click="exec('insertUnorderedList')"><x-filament::icon icon="heroicon-m-list-bullet" class="gest-icon" /></button>
                <button type="button" title="Elenco numerato" x-on:click="exec('insertOrderedList')"><x-filament::icon icon="heroicon-m-numbered-list" class="gest-icon" /></button>
            </span>
            <span class="gest-dy-group gest-dy-pop">
                <button type="button" title="Altro" x-on:click="menu = menu === 'more' ? null : 'more'"><x-filament::icon icon="heroicon-m-ellipsis-horizontal" class="gest-icon" /></button>
                <span class="gest-dy-popmenu gest-dy-more" x-show="menu === 'more'" x-cloak>
                    <button type="button" title="Barrato" x-on:click="exec('strikeThrough')"><s>S</s></button>
                    <button type="button" title="Allinea a sinistra" x-on:click="exec('justifyLeft')"><x-filament::icon icon="heroicon-m-bars-3-bottom-left" class="gest-icon" /></button>
                    <button type="button" title="Centra" x-on:click="exec('justifyCenter')"><x-filament::icon icon="heroicon-m-bars-3" class="gest-icon" /></button>
                    <button type="button" title="Allinea a destra" x-on:click="exec('justifyRight')"><x-filament::icon icon="heroicon-m-bars-3-bottom-right" class="gest-icon" /></button>
                    <button type="button" title="Aumenta rientro" x-on:click="exec('indent')"><x-filament::icon icon="heroicon-m-arrow-right-end-on-rectangle" class="gest-icon" /></button>
                    <button type="button" title="Riduci rientro" x-on:click="exec('outdent')"><x-filament::icon icon="heroicon-m-arrow-left-start-on-rectangle" class="gest-icon" /></button>
                </span>
            </span>
        </div>
        <div x-ref="area" wire:ignore class="gest-dy-area gest-dy-body" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Testo del trattamento" spellcheck="true" x-on:input="changed()" x-on:keydown.ctrl.s.prevent="save()" x-on:keydown.meta.s.prevent="save()"></div>
    </div>
</div>
