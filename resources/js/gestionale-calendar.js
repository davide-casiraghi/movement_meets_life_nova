// Calendar of the physiotherapy panel (/gestionale/calendario), built on FullCalendar.
// Exposes an Alpine component used by resources/views/filament/pages/calendario.blade.php.
import { Calendar } from '@fullcalendar/core';
import itLocale from '@fullcalendar/core/locales/it';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import interactionPlugin from '@fullcalendar/interaction';

window.gestionaleCalendar = ({ $wire, initialView = 'timeGridWeek', initialDate = null }) => ({
    calendar: null,
    title: '',
    view: initialView,
    professional: '',
    showCancelled: false,

    // Popover of the clicked event
    detail: null,
    popover: { top: 0, left: 0 },
    menuOpen: false,
    paidOpen: false,

    // "Duplica" side panel
    duplicate: null,
    copyNotes: true,
    month: null,
    picked: {},

    init() {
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
            selectMirror: true,
            editable: true,
            eventTimeFormat: { hour: '2-digit', minute: '2-digit' },
            noEventsText: 'Nessun evento in questo periodo',

            events: (info, success, failure) => {
                $wire
                    .getEvents(info.startStr, info.endStr, this.professional ? Number(this.professional) : null, this.showCancelled)
                    .then(success)
                    .catch(failure);
            },

            select: (info) => {
                $wire.mountAction('createEvent', { start: info.startStr, end: info.endStr });
                this.calendar.unselect();
            },

            eventClick: (info) => {
                info.jsEvent.preventDefault();
                this.openDetail(Number(info.event.id), info.el);
            },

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

    prev() { this.calendar.prev(); },
    next() { this.calendar.next(); },
    today() { this.calendar.today(); },
    changeView(view) { this.calendar.changeView(view); },
    refetch() { this.calendar.refetchEvents(); },
});
