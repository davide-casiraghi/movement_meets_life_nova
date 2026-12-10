// Calendar of the reminders (/gestionale/reminders, tab "Reminders"), built on FullCalendar like
// the Calendario. Exposes an Alpine component used by resources/views/filament/pages/reminders.blade.php.
import { Calendar } from '@fullcalendar/core';
import itLocale from '@fullcalendar/core/locales/it';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import interactionPlugin from '@fullcalendar/interaction';
import { calendarSelection } from './calendar-selection';

window.gestionaleReminders = ({ $wire, initialView = 'timeGridWeek' }) => ({
    calendar: null,
    title: '',
    view: initialView,
    showDone: true,

    // As the Calendario: click selects, double click creates (on a reminder: opens it); copy, paste, delete.
    ...calendarSelection({
        create: ({ start }) => $wire.mountAction('createReminder', { start }),
        paste: (id, start) => $wire.pasteReminder(id, start),
        remove: (id) => $wire.mountAction('removeReminder', { id }),
        open: (id) => $wire.mountAction('editReminder', { id }),
        texts: { copied: 'Reminder copiato', noCopy: 'Nessun reminder copiato' },
    }),

    init() {
        this.calendar = new Calendar(this.$refs.calendar, {
            plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
            locale: itLocale,
            initialView,
            headerToolbar: false,
            height: '100%',
            firstDay: 1,
            nowIndicator: true,
            allDaySlot: false,
            slotMinTime: '06:00:00',
            slotMaxTime: '23:00:00',
            scrollTime: '08:00:00',
            slotDuration: '00:15:00',
            slotLabelInterval: '01:00',
            slotLabelFormat: { hour: 'numeric' },
            dayHeaderFormat: { weekday: 'short', day: '2-digit', month: '2-digit', omitCommas: true },
            titleFormat: { day: 'numeric', month: 'short', year: 'numeric' },
            titleRangeSeparator: ' - ',
            // A reminder is a moment: shown as 30 minutes, it can be moved but not resized.
            defaultTimedEventDuration: '00:30:00',
            selectable: true,
            editable: true,
            eventDurationEditable: false,
            ...this.selectionOptions(),
            eventTimeFormat: { hour: '2-digit', minute: '2-digit' },
            noEventsText: 'Nessun reminder in questo periodo',

            events: (info, success, failure) => {
                $wire.getReminders(info.startStr, info.endStr, this.showDone).then(success).catch(failure);
            },

            // Dragging over cells: a new reminder at that time (a click selects the cell).
            select: (info) => {
                if (this.selecting) { return; }
                $wire.mountAction('createReminder', { start: info.startStr });
                this.calendar.unselect();
            },

            // A click selects the reminder; a double click opens it.
            eventClick: (info) => {
                info.jsEvent.preventDefault();
                this.selectEvent(info.event.id);
            },

            eventDrop: (info) => {
                $wire.moveReminder(Number(info.event.id), info.event.startStr)
                    .then((ok) => { if (! ok) info.revert(); })
                    .catch(() => info.revert());
            },

            datesSet: () => {
                this.title = this.calendar.view.title;
                this.view = this.calendar.view.type;
            },
        });

        this.calendar.render();

        window.addEventListener('gestionale-reminders-refresh', () => this.calendar.refetchEvents());
        this.bindSelection();
    },

    prev() { this.calendar.prev(); },
    next() { this.calendar.next(); },
    today() { this.calendar.today(); },
    changeView(view) { this.calendar.changeView(view); },
    refetch() { this.calendar.refetchEvents(); },
});
