{{-- Toolbar of the small text editor (gestNoteEditor): the diary and "Prossima seduta" of "Ragionamento clinico". --}}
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
