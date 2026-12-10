{{-- Right click menu of the calendars (Calendario, Reminders): "Copia" and "Cancella" on an item, "Incolla" on a cell
     (also cmd/ctrl+C, V and Backspace). State and methods: resources/js/calendar-selection.js. --}}
<div class="gest-cal-ctx gest-cal-more-menu" x-show="contextMenu" x-cloak role="menu"
     x-bind:style="contextMenu && { top: contextMenu.top + 'px', left: contextMenu.left + 'px' }"
     x-on:click.outside="contextMenu = null" x-on:contextmenu.prevent>
    <template x-if="contextMenu?.type === 'event'">
        <div class="gest-cal-ctx-items">
            <button type="button" role="menuitem" x-on:click="copy()">
                <x-filament::icon icon="heroicon-o-document-duplicate" class="gest-icon" /> Copia
                <kbd class="gest-cal-ctx-kbd">⌘C</kbd>
            </button>
            <button type="button" role="menuitem" class="gest-cal-ctx-danger" x-on:click="removeSelected()">
                <x-filament::icon icon="heroicon-o-trash" class="gest-icon" /> Cancella
                <kbd class="gest-cal-ctx-kbd">⌘⌫</kbd>
            </button>
        </div>
    </template>
    <template x-if="contextMenu?.type === 'cell'">
        <button type="button" role="menuitem" x-on:click="paste()" x-bind:disabled="! copied" x-bind:title="copied ? 'Incolla «' + copied.title + '»' : 'Copia prima con il tasto destro o ⌘C'">
            <x-filament::icon icon="heroicon-o-clipboard-document" class="gest-icon" /> Incolla
            <kbd class="gest-cal-ctx-kbd">⌘V</kbd>
        </button>
    </template>
</div>
