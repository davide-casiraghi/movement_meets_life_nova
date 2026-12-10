// Calendar of the physiotherapy panel (/gestionale/calendario), built on FullCalendar.
// Exposes an Alpine component used by resources/views/filament/pages/calendario.blade.php.
import { Calendar } from '@fullcalendar/core';
import itLocale from '@fullcalendar/core/locales/it';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import interactionPlugin from '@fullcalendar/interaction';

const FILTERS_KEY = 'gestionale-calendar-filters';

window.gestionaleCalendar = ({ $wire, initialView = 'timeGridWeek', initialDate = null }) => ({
    calendar: null,
    title: '',
    view: initialView,
    // "Filtri calendario" side panel, remembered in this browser.
    filtersOpen: false,
    filters: { calendar: true, professionals: [], colors: [], labels: [], statuses: [], types: [] },

    // Popover of the clicked event
    detail: null,
    popover: { top: 0, left: 0 },
    menuOpen: false,
    paidOpen: false,

    // Selection: a cell ({ start, allDay }) or an event (its id), with the highlighted border;
    // the event copied (cmd/ctrl+C or "Copia"), pasted on the selected cell (cmd/ctrl+V or "Incolla").
    selectedCell: null,
    selectedEvent: null,
    copied: null,
    contextMenu: null,
    selecting: false,

    // "Duplica" side panel
    duplicate: null,
    copyNotes: true,
    month: null,
    picked: {},

    init() {
        try {
            const saved = JSON.parse(localStorage.getItem(FILTERS_KEY) || 'null');
            if (saved && typeof saved === 'object') {
                for (const key of Object.keys(this.filters)) {
                    if (key === 'calendar') { this.filters.calendar = saved.calendar !== false; }
                    else if (Array.isArray(saved[key])) { this.filters[key] = saved[key].map(String); }
                }
            }
        } catch (e) { /* ignore a broken value */ }

        this.calendar = new Calendar(this.$refs.calendar, {
            plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
            locale: itLocale,
            initialView,
            initialDate: initialDate || undefined,
            headerToolbar: false,
            height: '100%',
            firstDay: 1,
            nowIndicator: true,
            allDayText: 'Tutto il giorno',
            slotMinTime: '07:00:00',
            slotMaxTime: '21:00:00',
            scrollTime: '08:00:00',
            slotDuration: '00:15:00',
            slotLabelInterval: '01:00',
            slotLabelFormat: { hour: 'numeric' },
            dayHeaderFormat: { weekday: 'short', day: '2-digit', month: '2-digit', omitCommas: true },
            titleFormat: { day: 'numeric', month: 'short', year: 'numeric' },
            titleRangeSeparator: ' - ',
            selectable: true,
            // A click selects the cell (dateClick); dragging over cells creates an event (select).
            selectMinDistance: 5,
            unselectCancel: '.gest-cal-ctx',
            editable: true,
            eventTimeFormat: { hour: '2-digit', minute: '2-digit' },
            noEventsText: 'Nessun evento in questo periodo',

            events: (info, success, failure) => {
                $wire
                    .getEvents(info.startStr, info.endStr, JSON.parse(JSON.stringify(this.filters)))
                    .then(success)
                    .catch(failure);
            },

            select: (info) => {
                if (this.selecting) { return; }
                $wire.mountAction('createEvent', { start: info.startStr, end: info.endStr });
                this.calendar.unselect();
            },

            unselect: () => { if (! this.selecting) { this.selectedCell = null; } },

            dateClick: (info) => {
                this.closeDetail();
                this.selectCell(info.allDay ? this.key(info.date) : this.localTime(info.date), info.allDay);
            },

            eventClick: (info) => {
                info.jsEvent.preventDefault();
                this.hideTooltip();
                this.selectEvent(info.event.id);
                this.openDetail(Number(info.event.id), info.el);
            },

            eventClassNames: (arg) => (arg.event.id === this.selectedEvent ? ['gest-event-selected'] : []),

            eventDidMount: (info) => {
                info.el.addEventListener('contextmenu', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    this.hideTooltip();
                    this.closeDetail();
                    this.selectEvent(info.event.id);
                    this.openContextMenu(event, 'event');
                });
            },

            eventMouseEnter: (info) => this.showTooltip(info.event, info.el),
            eventMouseLeave: () => this.hideTooltip(),
            eventDragStart: () => this.hideTooltip(),
            eventResizeStart: () => this.hideTooltip(),

            eventDrop: (info) => this.move(info),
            eventResize: (info) => this.move(info),

            datesSet: () => {
                this.detail = null;
                this.title = this.calendar.view.title;
                this.view = this.calendar.view.type;
            },
        });

        this.calendar.render();

        window.addEventListener('gestionale-calendar-refresh', () => this.calendar.refetchEvents());

        const root = this.$refs.calendar;
        // Double click on a cell: new event there (on an event: nothing more than the click).
        root.addEventListener('dblclick', (event) => {
            if (event.target.closest('.fc-event')) { return; }
            const cell = this.cellAt(event.clientX, event.clientY);
            if (! cell) { return; }
            this.closeDetail();
            this.clearSelection();
            if (cell.allDay) {
                $wire.mountAction('createEvent', { start: cell.start });
            } else {
                $wire.mountAction('createEvent', { start: this.iso(cell.start), end: this.iso(this.slotEnd(cell.start)) });
            }
        });
        // Right click on a cell: selected, with "Incolla".
        root.addEventListener('contextmenu', (event) => {
            if (event.target.closest('.fc-event')) { return; }
            const cell = this.cellAt(event.clientX, event.clientY);
            if (! cell) { return; }
            event.preventDefault();
            this.closeDetail();
            this.selectCell(cell.start, cell.allDay);
            this.openContextMenu(event, 'cell');
        });
        window.addEventListener('keydown', (event) => this.shortcut(event));
        window.addEventListener('scroll', () => { this.contextMenu = null; }, true);
    },

    // ---- Selection, Copia / Incolla -----------------------------------

    /** The cell under the mouse: { start: "YYYY-MM-DDTHH:MM:SS" (or "YYYY-MM-DD"), allDay }. */
    cellAt(x, y) {
        const under = document.elementsFromPoint(x, y);
        const day = under.find((el) => el.matches?.('.fc-timegrid-col[data-date], .fc-daygrid-day[data-date]'));
        if (! day) { return null; }
        if (day.matches('.fc-daygrid-day')) { return { start: day.dataset.date, allDay: true }; }
        const slot = under.find((el) => el.matches?.('.fc-timegrid-slot-lane[data-time]'));
        return slot ? { start: day.dataset.date + 'T' + slot.dataset.time, allDay: false } : null;
    },

    /** "YYYY-MM-DDTHH:MM:SS" in the local time of the browser (as the cells of FullCalendar). */
    localTime(date) {
        const pad = (n) => String(n).padStart(2, '0');
        return this.key(date) + 'T' + pad(date.getHours()) + ':' + pad(date.getMinutes()) + ':00';
    },

    /** A local "YYYY-MM-DDTHH:MM:SS" with its time zone, for the server. */
    iso(local) {
        return new Date(local).toISOString();
    },

    /** 15 minutes after a local "YYYY-MM-DDTHH:MM:SS". */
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
        this.contextMenu = { type, top: Math.min(event.clientY, window.innerHeight - 60), left: Math.min(event.clientX, window.innerWidth - 180) };
    },

    copy() {
        this.contextMenu = null;
        if (! this.selectedEvent) { return; }
        const event = this.calendar.getEventById(this.selectedEvent);
        this.copied = { id: Number(this.selectedEvent), title: event?.title ?? '' };
        this.notify('Evento copiato', 'Seleziona una casella libera e incolla con ⌘V / Ctrl+V o con il tasto destro.');
    },

    /** "Cancella" (right click or cmd/ctrl+Backspace): the confirmation of "Elimina" of the popover. */
    removeSelected() {
        this.contextMenu = null;
        if (! this.selectedEvent) { return; }
        const id = Number(this.selectedEvent);
        this.closeDetail();
        $wire.mountAction('removeEvent', { id });
    },

    async paste() {
        this.contextMenu = null;
        if (! this.copied) { this.notify('Nessun evento copiato', 'Seleziona un evento e copialo con ⌘C / Ctrl+C o con il tasto destro.', 'warning'); return; }
        if (! this.selectedCell) { this.notify('Seleziona la casella dove incollare l’evento', null, 'warning'); return; }
        const cell = this.selectedCell;
        const pasted = await $wire.pasteEvent(this.copied.id, cell.allDay ? cell.start : this.iso(cell.start));
        if (pasted) { this.calendar.refetchEvents(); }
    },

    /** cmd/ctrl+C, V and Backspace, not while writing in a field or with a dialog open. */
    shortcut(event) {
        if (event.key === 'Escape') { this.contextMenu = null; return; }
        if (! (event.metaKey || event.ctrlKey) || event.altKey || event.shiftKey) { return; }
        const key = event.key.toLowerCase();
        if (key !== 'c' && key !== 'v' && key !== 'backspace') { return; }
        const target = event.target;
        if (target.closest?.('input, textarea, select, [contenteditable="true"], .fi-modal-window')) { return; }
        if (document.querySelector('.fi-modal-open, .fi-modal.fi-modal-open')) { return; }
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

    // ---- Hover tooltip --------------------------------------------------

    showTooltip(event, el) {
        const data = event.extendedProps.tooltip;
        if (! data || this.detail) { return; }

        if (! this.tooltipEl) {
            this.tooltipEl = document.createElement('div');
            this.tooltipEl.className = 'gest-event-tooltip';
            this.tooltipEl.setAttribute('role', 'tooltip');
            document.body.appendChild(this.tooltipEl);
        }

        const tip = this.tooltipEl;
        const line = (text, cls) => { const d = document.createElement('div'); d.className = cls; d.textContent = text; return d; };
        const calendar = line(data.calendar, 'gest-event-tooltip-calendar');
        calendar.insertAdjacentHTML('afterbegin', '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="4" width="14" height="13" rx="2"/><path d="M3 8h14M7 2.5v3M13 2.5v3"/></svg>');
        tip.replaceChildren(
            line(data.heading, 'gest-event-tooltip-heading'),
            line(`${data.time} ${data.title}`, 'gest-event-tooltip-time'),
            calendar,
            line([data.professional, data.status].filter(Boolean).join(' - '), 'gest-event-tooltip-meta'),
        );

        // To the right of the event, or to its left when there is no room.
        tip.classList.remove('gest-event-tooltip-left');
        tip.style.visibility = 'hidden';
        tip.classList.add('gest-event-tooltip-open');
        const box = el.getBoundingClientRect();
        const { width, height } = tip.getBoundingClientRect();
        let left = box.right + 12;
        if (left + width > window.innerWidth - 12) {
            left = box.left - width - 12;
            tip.classList.add('gest-event-tooltip-left');
        }
        const top = Math.max(12, Math.min(window.innerHeight - height - 12, box.top + Math.min(box.height, 40) / 2 - 22));
        tip.style.left = `${Math.max(12, left)}px`;
        tip.style.top = `${top}px`;
        tip.style.setProperty('--arrow-top', `${Math.max(12, Math.min(height - 12, box.top + Math.min(box.height, 40) / 2 - top))}px`);
        tip.style.visibility = '';
    },

    hideTooltip() {
        this.tooltipEl?.classList.remove('gest-event-tooltip-open');
    },

    // ---- Popover --------------------------------------------------------

    async openDetail(id, el) {
        this.menuOpen = false;
        this.paidOpen = false;
        const detail = await $wire.eventDetails(id);
        const box = el.getBoundingClientRect();
        const width = Math.min(448, window.innerWidth - 24);
        const height = 330;
        let left = box.right + 12;
        if (left + width > window.innerWidth - 12) { left = box.left - width - 12; }
        if (left < 12) { left = Math.max(12, Math.min(window.innerWidth - width - 12, box.left)); }
        const top = Math.max(12, Math.min(window.innerHeight - height - 12, box.top - 20));
        this.popover = { top, left };
        this.detail = detail;
    },

    closeDetail() {
        this.detail = null;
        this.menuOpen = false;
        this.paidOpen = false;
    },

    async setPaid(paid) {
        this.paidOpen = false;
        if (! this.detail || this.detail.paid === paid) { return; }
        await $wire.setEventPaid(this.detail.id, paid);
        this.detail.paid = paid;
    },

    edit() {
        const id = this.detail.id;
        this.closeDetail();
        $wire.mountAction('editEvent', { id });
    },

    remove() {
        const id = this.detail.id;
        this.closeDetail();
        $wire.mountAction('removeEvent', { id });
    },

    // ---- Duplica -------------------------------------------------------

    startDuplicate() {
        this.filtersOpen = false;
        this.duplicate = { ...this.detail };
        this.closeDetail();
        this.copyNotes = true;
        this.picked = {};
        const now = new Date();
        this.month = new Date(now.getFullYear(), now.getMonth(), 1);
        this.$nextTick(() => this.calendar.updateSize());
    },

    closeDuplicate() {
        this.duplicate = null;
        this.$nextTick(() => this.calendar.updateSize());
    },

    // ---- Filtri calendario -------------------------------------------

    toggleFilters() {
        this.filtersOpen = ! this.filtersOpen;
        if (this.filtersOpen) { this.duplicate = null; }
        this.$nextTick(() => this.calendar.updateSize());
    },

    /** Called when a filter changes: remember it and reload the events. */
    applyFilters() {
        try { localStorage.setItem(FILTERS_KEY, JSON.stringify(this.filters)); } catch (e) { /* private mode */ }
        this.calendar.refetchEvents();
    },

    clearFilters() {
        this.filters = { calendar: true, professionals: [], colors: [], labels: [], statuses: [], types: [] };
        this.applyFilters();
    },

    /** How many filters are on, for the badge of the funnel. */
    get activeFilters() {
        const f = this.filters;
        return (f.calendar ? 0 : 1) + f.professionals.length + f.colors.length + f.labels.length + f.statuses.length + f.types.length;
    },

    key(date) {
        return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
    },

    get monthDays() {
        if (! this.month) { return []; }
        const first = new Date(this.month);
        const offset = (first.getDay() + 6) % 7; // Monday first
        const today = this.key(new Date());
        return Array.from({ length: 42 }, (_, i) => {
            const date = new Date(first.getFullYear(), first.getMonth(), 1 - offset + i);
            const key = this.key(date);
            return { key, day: date.getDate(), inMonth: date.getMonth() === first.getMonth(), today: key === today };
        });
    },

    get years() {
        const year = new Date().getFullYear();
        return [year - 1, year, year + 1, year + 2, year + 3];
    },

    shiftMonth(step) {
        this.month = new Date(this.month.getFullYear(), this.month.getMonth() + step, 1);
    },

    setMonth(month, year) {
        this.month = new Date(Number(year), Number(month), 1);
    },

    togglePick(key) {
        if (this.picked[key]) {
            const { [key]: removed, ...rest } = this.picked;
            this.picked = rest;
        } else {
            this.picked = { ...this.picked, [key]: { start: this.duplicate.start, end: this.duplicate.end } };
        }
    },

    get pickedList() {
        return Object.keys(this.picked).sort().map((key) => {
            const [y, m, d] = key.split('-').map(Number);
            const label = new Date(y, m - 1, d).toLocaleDateString('it-IT', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' })
                .replace(/(^|\s)\S/g, (c) => c.toUpperCase()).replace('.', '');
            return { key, label, times: this.picked[key] };
        });
    },

    async createDuplicates() {
        const dates = this.pickedList.map(({ key, times }) => ({ date: key, start: times.start, end: times.end }));
        if (! dates.length) { return; }
        const created = await $wire.duplicateEvent(this.duplicate.id, this.copyNotes, dates);
        if (created > 0) {
            this.closeDuplicate();
            this.calendar.refetchEvents();
        }
    },

    move(info) {
        $wire
            .moveEvent(Number(info.event.id), info.event.startStr, info.event.endStr ?? info.event.startStr)
            .then((ok) => { if (! ok) info.revert(); })
            .catch(() => info.revert());
    },

    /** "Stampa" in the ⋮ menu: the print dialog, with the period on screen. */
    printCalendar() {
        const view = this.calendar.view;
        const end = new Date(view.currentEnd);
        end.setDate(end.getDate() - 1);
        $wire.mountAction('printCalendar', { start: this.key(view.currentStart), end: this.key(end) });
    },

    prev() { this.calendar.prev(); },
    next() { this.calendar.next(); },
    today() { this.calendar.today(); },
    changeView(view) { this.calendar.changeView(view); },
    refetch() { this.calendar.refetchEvents(); },
});
