// Selection, copy, paste and delete in the FullCalendar calendars of the gestionale
// (Calendario: gestionale-calendar.js, Reminders: gestionale-reminders.js).
//
// A click selects a cell or an event (highlighted border); a double click on a cell creates a new
// item there. cmd/ctrl+C copies the selected item, cmd/ctrl+V pastes it on the selected cell,
// cmd/ctrl+Backspace deletes it; the right click menu (calendar-context-menu.blade.php) does the
// same. The server checks that the pasted item fits.
//
// Spread into the Alpine component: ...calendarSelection({ ... }). The component then puts
// ...this.selectionOptions() in the options of its Calendar and calls this.bindSelection() after render().

/**
 * @param {object} config
 * @param {(cell: {start: string, end: ?string, allDay: boolean}) => void} config.create  new item (double click on a cell)
 * @param {(id: number, start: string) => Promise<boolean>} config.paste  the copy at start (ISO, or "YYYY-MM-DD" for a day)
 * @param {(id: number) => void} config.remove  asks to delete the item
 * @param {?(id: number) => void} config.open  double click on an item (none: nothing)
 * @param {{ copied: string, noCopy: string }} config.texts  notifications
 */
export function calendarSelection({ create, paste, remove, open = null, texts }) {
    return {
        selectedCell: null,
        selectedEvent: null,
        copied: null,
        contextMenu: null,
        selecting: false,

        /** Options for FullCalendar: click selects, dragging over cells still creates. */
        selectionOptions() {
            return {
                selectMinDistance: 5,
                // The context menu and the "Nuovo evento" button keep the cell selected.
                unselectCancel: '.gest-cal-ctx, .gest-cal-new',
                unselect: () => { if (! this.selecting) { this.selectedCell = null; } },
                dateClick: (info) => {
                    this.beforeSelect?.();
                    this.selectCell(info.allDay ? this.dayKey(info.date) : this.localTime(info.date), info.allDay);
                },
                eventClassNames: (arg) => (arg.event.id === this.selectedEvent ? ['gest-event-selected'] : []),
                eventDidMount: (info) => {
                    // Read-only items (the days at an RSA): no menu, no double click.
                    if (info.event.extendedProps.readOnly) { return; }
                    info.el.addEventListener('contextmenu', (event) => {
                        event.preventDefault();
                        event.stopPropagation();
                        this.beforeSelect?.();
                        this.selectEvent(info.event.id);
                        this.openContextMenu(event, 'event');
                    });
                    if (open) {
                        info.el.addEventListener('dblclick', (event) => {
                            event.stopPropagation();
                            open(Number(info.event.id));
                        });
                    }
                },
            };
        },

        /** "Nuovo evento" with a cell selected: the new item starts there (as a double click on it). */
        createAtSelection() {
            const cell = this.selectedCell;
            if (! cell) { return false; }
            this.clearSelection();
            create(cell.allDay
                ? { start: cell.start, end: null, allDay: true }
                : { start: this.iso(cell.start), end: this.iso(this.slotEnd(cell.start)), allDay: false });
            return true;
        },

        /** Double click and right click on the cells, the keyboard shortcuts. */
        bindSelection() {
            const root = this.$refs.calendar;
            root.addEventListener('dblclick', (event) => {
                if (event.target.closest('.fc-event')) { return; }
                const cell = this.cellAt(event.clientX, event.clientY);
                if (! cell) { return; }
                this.beforeSelect?.();
                this.clearSelection();
                create(cell.allDay
                    ? { start: cell.start, end: null, allDay: true }
                    : { start: this.iso(cell.start), end: this.iso(this.slotEnd(cell.start)), allDay: false });
            });
            root.addEventListener('contextmenu', (event) => {
                if (event.target.closest('.fc-event')) { return; }
                const cell = this.cellAt(event.clientX, event.clientY);
                if (! cell) { return; }
                event.preventDefault();
                this.beforeSelect?.();
                this.selectCell(cell.start, cell.allDay);
                this.openContextMenu(event, 'cell');
            });
            window.addEventListener('keydown', (event) => this.shortcut(event));
            window.addEventListener('scroll', () => { this.contextMenu = null; }, true);
        },

        /** The cell under the mouse: { start: local "YYYY-MM-DDTHH:MM:SS" (or "YYYY-MM-DD"), allDay }. */
        cellAt(x, y) {
            const under = document.elementsFromPoint(x, y);
            const day = under.find((el) => el.matches?.('.fc-timegrid-col[data-date], .fc-daygrid-day[data-date]'));
            if (! day || ! this.$refs.calendar.contains(day)) { return null; }
            if (day.matches('.fc-daygrid-day')) { return { start: day.dataset.date, allDay: true }; }
            const slot = under.find((el) => el.matches?.('.fc-timegrid-slot-lane[data-time]'));
            return slot ? { start: day.dataset.date + 'T' + slot.dataset.time, allDay: false } : null;
        },

        dayKey(date) {
            const pad = (n) => String(n).padStart(2, '0');
            return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
        },

        /** "YYYY-MM-DDTHH:MM:SS" in the local time of the browser (as the cells of FullCalendar). */
        localTime(date) {
            const pad = (n) => String(n).padStart(2, '0');
            return this.dayKey(date) + 'T' + pad(date.getHours()) + ':' + pad(date.getMinutes()) + ':00';
        },

        /** A local "YYYY-MM-DDTHH:MM:SS" with its time zone, for the server. */
        iso(local) {
            return new Date(local).toISOString();
        },

        /** 15 minutes (a cell) after a local "YYYY-MM-DDTHH:MM:SS". */
        slotEnd(start) {
            const date = new Date(start);
            date.setMinutes(date.getMinutes() + 15);
            return this.localTime(date);
        },

        selectCell(start, allDay) {
            this.setSelectedEvent(null);
            this.selectedCell = { start, allDay };
            // The highlight of FullCalendar, with a border (.fc-highlight in the theme).
            this.selecting = true;
            this.calendar.select(allDay ? { start, allDay: true } : { start, end: this.slotEnd(start) });
            this.selecting = false;
        },

        selectEvent(id) {
            this.selectedCell = null;
            this.selecting = true;
            this.calendar.unselect();
            this.selecting = false;
            this.setSelectedEvent(String(id));
        },

        setSelectedEvent(id) {
            const previous = this.selectedEvent;
            this.selectedEvent = id;
            // Rendered again, so eventClassNames gives (or takes away) the border.
            for (const eventId of [previous, id]) {
                const event = eventId ? this.calendar.getEventById(eventId) : null;
                if (event) { event.setExtendedProp('selectedAt', Date.now()); }
            }
        },

        clearSelection() {
            this.selectedCell = null;
            this.selecting = true;
            this.calendar.unselect();
            this.selecting = false;
            this.setSelectedEvent(null);
        },

        openContextMenu(event, type) {
            this.contextMenu = { type, top: Math.min(event.clientY, window.innerHeight - 90), left: Math.min(event.clientX, window.innerWidth - 180) };
        },

        copy() {
            this.contextMenu = null;
            if (! this.selectedEvent) { return; }
            const event = this.calendar.getEventById(this.selectedEvent);
            this.copied = { id: Number(this.selectedEvent), title: event?.title ?? '' };
            this.notify(texts.copied, 'Seleziona una casella libera e incolla con ⌘V / Ctrl+V o con il tasto destro.');
        },

        async paste() {
            this.contextMenu = null;
            if (! this.copied) { this.notify(texts.noCopy, 'Selezionalo e copialo con ⌘C / Ctrl+C o con il tasto destro.', 'warning'); return; }
            if (! this.selectedCell) { this.notify('Seleziona la casella dove incollare', null, 'warning'); return; }
            const cell = this.selectedCell;
            const pasted = await paste(this.copied.id, cell.allDay ? cell.start : this.iso(cell.start));
            if (pasted) { this.calendar.refetchEvents(); }
        },

        /** "Cancella" (right click or cmd/ctrl+Backspace): asks for confirmation. */
        removeSelected() {
            this.contextMenu = null;
            if (! this.selectedEvent) { return; }
            const id = Number(this.selectedEvent);
            this.beforeSelect?.();
            remove(id);
        },

        /** cmd/ctrl+C, V and Backspace, not while writing in a field or with a dialog open. */
        shortcut(event) {
            if (event.key === 'Escape') { this.contextMenu = null; return; }
            if (! (event.metaKey || event.ctrlKey) || event.altKey || event.shiftKey) { return; }
            const key = event.key.toLowerCase();
            if (key !== 'c' && key !== 'v' && key !== 'backspace') { return; }
            if (! this.$refs.calendar?.isConnected) { return; }
            if (event.target.closest?.('input, textarea, select, [contenteditable="true"], .fi-modal-window')) { return; }
            if (document.querySelector('.fi-modal-open')) { return; }
            if (key === 'backspace') {
                if (! this.selectedEvent) { return; }
                event.preventDefault();
                this.removeSelected();
            } else if (key === 'c') {
                if (! this.selectedEvent || String(window.getSelection?.() ?? '') !== '') { return; }
                event.preventDefault();
                this.copy();
            } else if (this.selectedCell) {
                event.preventDefault();
                this.paste();
            }
        },

        notify(title, body = null, status = 'success') {
            if (! window.FilamentNotification) { return; }
            const notification = new window.FilamentNotification().title(title);
            if (body) { notification.body(body); }
            notification[status]().send();
        },
    };
}
