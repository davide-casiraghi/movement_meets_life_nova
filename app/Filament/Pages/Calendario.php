<?php

namespace App\Filament\Pages;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Filament\Forms\Components\ServiceTitleInput;
use App\Filament\Support\FormHelpers;
use App\Models\Appointment;
use App\Models\GestionaleMember;
use App\Models\Label;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Models\AccessLog;
use App\Services\Gestionale\AvailabilityFinder;
use App\Services\Gestionale\CalendarPdf;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * Calendar of the practice: day / week / month / agenda views (FullCalendar),
 * "Nuovo evento" modal with the price list services and "Trova disponibilità".
 */
class Calendario extends Page
{
    protected static ?string $slug = 'calendario';

    protected static ?string $navigationLabel = 'Calendario';

    protected static ?string $title = 'Calendario';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.calendario';

    /** Durations offered by "Trova disponibilità" (minutes). */
    public const DURATIONS = [15, 30, 45, 60, 90];

    /** Max occurrences created for a recurring event. */
    public const MAX_OCCURRENCES = 104;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Appointment::class);
    }

    /** ?evento={id}: the calendar opens on the day of that event, with "Modifica evento" open (link from Prenotazioni online). */
    #[Url(as: 'evento')]
    public ?int $event = null;

    /** First day shown by the calendar (Y-m-d), null for today. */
    public ?string $initialDate = null;

    public function mount(): void
    {
        $appointment = $this->event ? Appointment::find($this->event) : null;

        if ($appointment && auth()->user()->can('update', $appointment)) {
            $this->initialDate = $appointment->starts_at->copy()->setTimezone(config('gestionale.timezone'))->toDateString();
            $this->defaultAction = 'editEvent';
            $this->defaultActionArguments = ['id' => $appointment->id];
        }
    }

    public function getHeading(): string
    {
        return '';
    }

    // ------------------------------------------------------------------
    // Data for the calendar (called from resources/js/gestionale-calendar.js)
    // ------------------------------------------------------------------

    /**
     * Events between two ISO dates, as FullCalendar event objects, with the "Filtri calendario"
     * of the side panel. An empty list means no filter; with no status chosen the cancelled
     * events are hidden. The events without a professional are shown with any staff member.
     *
     * @param  array{calendar?: bool, professionals?: array<int>, colors?: array<string>, labels?: array<int>, statuses?: array<string>, types?: array<string>}  $filters
     * @return array<int, array<string, mixed>>
     */
    public function getEvents(string $start, string $end, array $filters = []): array
    {
        $tz = config('gestionale.timezone');
        $list = fn (string $key) => array_values(array_filter(Arr::wrap($filters[$key] ?? []), fn ($v) => is_scalar($v) && $v !== ''));
        $professionals = array_map('intval', $list('professionals'));
        $colors = array_map('strtoupper', $list('colors'));
        $labels = auth()->user()?->can('viewAny', Label::class) ? array_map('intval', $list('labels')) : [];
        $statuses = array_values(array_intersect($list('statuses'), array_column(AppointmentStatus::cases(), 'value')));
        $types = array_values(array_intersect($list('types'), array_column(AppointmentType::cases(), 'value')));

        // "Calendari disponibili": the only calendar of the practice, unticked.
        if (($filters['calendar'] ?? true) === false) {
            return [];
        }

        return [...$this->appointmentEvents($start, $end, $tz, $professionals, $colors, $labels, $statuses, $types), ...self::rsaEvents($start, $end)];
    }

    /**
     * The days at the RSA (Giornate RSA), as read-only blocks: a click opens the register.
     * Only the RSA and the hours, never patients.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function rsaEvents(string $start, string $end): array
    {
        if (! auth()->user()?->can('viewAny', \App\Models\RsaDay::class)) {
            return [];
        }

        $url = GiornateRsa::getUrl();

        return \App\Models\RsaDay::query()
            ->with('facility')
            ->whereBetween('date', [CarbonImmutable::parse($start)->toDateString(), CarbonImmutable::parse($end)->toDateString()])
            ->orderBy('date')
            ->get()
            ->map(function (\App\Models\RsaDay $day) use ($url) {
                $timed = $day->starts_at && $day->ends_at;
                $date = $day->date->format('Y-m-d');

                return [
                    'id' => 'rsa-'.$day->id,
                    'title' => $day->facility->name,
                    'start' => $timed ? $date.'T'.substr($day->starts_at, 0, 5) : $date,
                    'end' => $timed ? $date.'T'.substr($day->ends_at, 0, 5) : null,
                    'allDay' => ! $timed,
                    'editable' => false,
                    'backgroundColor' => $day->facility->color,
                    'borderColor' => $day->facility->color,
                    'textColor' => '#ffffff',
                    'classNames' => ['gest-event-rsa'],
                    'extendedProps' => [
                        'readOnly' => true,
                        'url' => $url,
                        'tooltip' => [
                            'heading' => $day->facility->name,
                            'time' => $day->timeLabel() ?: \App\Models\RsaDay::DURATIONS[$day->duration],
                            'title' => \App\Models\RsaDay::hoursText($day->hours).' ore',
                            'calendar' => 'Giornate RSA',
                            'professional' => null,
                            'status' => $day->isInvoiced() ? 'fatturata' : 'da fatturare',
                        ],
                    ],
                ];
            })
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function appointmentEvents(string $start, string $end, string $tz, array $professionals, array $colors, array $labels, array $statuses, array $types): array
    {
        return Appointment::query()
            ->with(['patient:id,first_name,last_name', 'professional.gestionaleMember', 'professional.profile'])
            ->overlapping(CarbonImmutable::parse($start)->utc(), CarbonImmutable::parse($end)->utc())
            ->when($professionals, fn ($q) => $q->where(fn ($q) => $q->whereIn('user_id', $professionals)->orWhereNull('user_id')))
            ->when($statuses, fn ($q) => $q->whereIn('status', $statuses), fn ($q) => $q->where('status', '!=', AppointmentStatus::Cancelled->value))
            ->when($types, fn ($q) => $q->whereIn('type', $types))
            ->when($labels, fn ($q) => $q->whereHas('labels', fn ($q) => $q->whereKey($labels)))
            ->orderBy('starts_at')
            ->get()
            // The colour shown: its own, or the one of the professional (not in the database).
            ->when($colors, fn (Collection $events) => $events->filter(fn (Appointment $a) => in_array(strtoupper(self::eventColor($a)), $colors, true)))
            ->values()
            ->map(fn (Appointment $a) => [
                'id' => (string) $a->id,
                'title' => $a->patient ? "{$a->patient->full_name} · {$a->title}" : $a->title,
                'start' => $a->starts_at->copy()->setTimezone($tz)->toIso8601String(),
                'end' => $a->ends_at->copy()->setTimezone($tz)->toIso8601String(),
                'backgroundColor' => self::eventColor($a),
                'borderColor' => self::eventColor($a),
                'textColor' => '#111827',
                'classNames' => ['gest-event-'.$a->status->value],
                // Hover tooltip (resources/js/gestionale-calendar.js): no notes or health data.
                'extendedProps' => ['tooltip' => [
                    'heading' => $a->patient?->full_name ?? $a->title,
                    'time' => $a->starts_at->copy()->setTimezone($tz)->format('H:i').'-'.$a->ends_at->copy()->setTimezone($tz)->format('H:i'),
                    'title' => $a->title,
                    'calendar' => (string) config('gestionale.calendar_name'),
                    // First and last name of the professional (Collaboratori, else the site profile, else the email).
                    'professional' => $a->professional?->getFilamentName(),
                    'status' => mb_strtolower($a->status->getLabel()),
                ]],
            ])
            ->all();
    }

    /**
     * Click on a free slot of "Trova disponibilità": writes start, end and professional
     * straight into the open event form (times in the practice time zone).
     * Done here rather than with three $wire.$set() calls, which would fire the
     * "keep the same duration" hook of the start field with the new end already set.
     */
    public function pickAvailabilitySlot(string $start, string $end, ?int $professionalId = null): void
    {
        $key = array_key_last($this->mountedActions ?? []);

        if ($key === null || ! in_array($this->mountedActions[$key]['name'] ?? null, ['createEvent', 'editEvent'], true)) {
            return;
        }

        $this->mountedActions[$key]['data']['starts_at'] = CarbonImmutable::parse($start)->format('Y-m-d H:i:s');
        $this->mountedActions[$key]['data']['ends_at'] = CarbonImmutable::parse($end)->format('Y-m-d H:i:s');

        if ($professionalId) {
            $this->mountedActions[$key]['data']['user_id'] = $professionalId;
        }
    }

    /** Drag & drop / resize in the calendar. */
    public function moveEvent(int $id, string $start, string $end): bool
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorize('update', $appointment);

        $appointment->update([
            'starts_at' => CarbonImmutable::parse($start)->utc(),
            'ends_at' => CarbonImmutable::parse($end)->utc(),
        ]);

        return true;
    }

    /**
     * Popover shown when an event is clicked: what it is, when, the patient and the
     * buttons. Opening it shows health data, so it is written to the access log.
     *
     * @return array<string, mixed>
     */
    public function eventDetails(int $id): array
    {
        $appointment = Appointment::with(['patient', 'professional.gestionaleMember'])->findOrFail($id);
        $this->authorize('view', $appointment);
        $appointment->logView();

        $tz = config('gestionale.timezone');
        $start = $appointment->starts_at->copy()->setTimezone($tz)->locale('it');
        $end = $appointment->ends_at->copy()->setTimezone($tz)->locale('it');
        $price = (float) $appointment->price > 0 ? FormHelpers::formatPrice($appointment->price).' €' : null;

        return [
            'id' => $appointment->id,
            'title' => $appointment->title,
            'color' => self::eventColor($appointment),
            'day' => $start->translatedFormat('j M Y'),
            'time' => $start->isSameDay($end)
                ? $start->format('H:i').' - '.$end->format('H:i')
                : $start->format('H:i').' - '.$end->translatedFormat('j M Y').', '.$end->format('H:i'),
            'price' => $price,
            'paid' => (bool) $appointment->paid,
            'patient' => $appointment->patient ? [
                'name' => $appointment->patient->full_name,
                'url' => \App\Filament\Resources\Patients\PatientResource::getUrl('view', ['record' => $appointment->patient]),
            ] : null,
            'calendar' => config('gestionale.calendar_name'),
            'professional' => $appointment->professional?->getFilamentName(),
            'status' => $appointment->status->getLabel(),
            'has_notes' => filled($appointment->notes),
            'start' => $start->format('H:i'),
            'end' => $end->format('H:i'),
        ];
    }

    /** "Non pagato" / "Pagato" in the popover. */
    public function setEventPaid(int $id, bool $paid): void
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorize('update', $appointment);
        $appointment->update(['paid' => $paid]);
    }

    /**
     * "Duplica": copies the event on the chosen days, each with its own times
     * ("HH:MM", practice time zone). Returns how many events were created.
     *
     * @param  list<array{date?: string, start?: string, end?: string}>  $dates
     */
    public function duplicateEvent(int $id, bool $copyNotes, array $dates): int
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorize('view', $appointment);
        $this->authorize('create', Appointment::class);

        $tz = config('gestionale.timezone');
        $slots = [];

        foreach (array_slice($dates, 0, self::MAX_OCCURRENCES) as $date) {
            $day = is_array($date) ? (string) ($date['date'] ?? '') : '';
            $from = is_array($date) ? (string) ($date['start'] ?? '') : '';
            $to = is_array($date) ? (string) ($date['end'] ?? '') : '';

            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || ! preg_match('/^\d{2}:\d{2}$/', $from) || ! preg_match('/^\d{2}:\d{2}$/', $to)) {
                continue;
            }

            try {
                $starts = CarbonImmutable::createFromFormat('!Y-m-d H:i', "{$day} {$from}", $tz);
                $ends = CarbonImmutable::createFromFormat('!Y-m-d H:i', "{$day} {$to}", $tz);
            } catch (\Throwable) {
                continue;
            }

            if ($starts && $ends && $starts->format('Y-m-d H:i') === "{$day} {$from}" && $ends->gt($starts)) {
                $slots[] = [$starts, $ends];
            }
        }

        if ($slots === []) {
            Notification::make()->warning()->title('Scegli almeno una data, con l\'orario di fine dopo quello di inizio')->send();

            return 0;
        }

        foreach ($slots as [$starts, $ends]) {
            self::copyAppointment($appointment, $starts, $ends, $copyNotes);
        }

        $count = count($slots);
        Notification::make()->success()->title($count > 1 ? "Creati {$count} eventi" : 'Evento creato')->send();

        return $count;
    }

    /** A copy of the appointment at another time: scheduled, not paid, with its labels. */
    private static function copyAppointment(Appointment $appointment, CarbonImmutable $starts, CarbonImmutable $ends, bool $copyNotes): Appointment
    {
        $copy = Appointment::create([
            ...Arr::only($appointment->getAttributes(), ['type', 'patient_id', 'service_id', 'user_id', 'title', 'price', 'color', 'address']),
            'status' => AppointmentStatus::Scheduled->value,
            'paid' => false,
            'notes' => $copyNotes ? $appointment->notes : null,
            'starts_at' => $starts->utc(),
            'ends_at' => $ends->utc(),
        ]);
        $copy->labels()->sync($appointment->labels()->pluck('labels.id'));

        return $copy;
    }

    /** Last time of the day in the calendar (slotMaxTime of resources/js/gestionale-calendar.js). */
    public const DAY_END = '21:00';

    /**
     * Copia / Incolla (cmd/ctrl+C and V, or the right click menu): the event copied, with its
     * duration, from the selected cell ($start: a time, or a day of the month view, keeping the
     * time of the event). It goes only if the cells it needs are free (no other event of the same
     * professional, cancelled ones apart) and it ends by the end of the day; else it says so.
     */
    public function pasteEvent(int $id, string $start): bool
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorize('view', $appointment);
        $this->authorize('create', Appointment::class);

        $tz = config('gestionale.timezone');
        $original = $appointment->starts_at->copy()->setTimezone($tz);

        try {
            $starts = preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)
                ? CarbonImmutable::createFromFormat('!Y-m-d H:i', $start.' '.$original->format('H:i'), $tz)
                : CarbonImmutable::parse($start, $tz)->setTimezone($tz);
        } catch (\Throwable) {
            Notification::make()->warning()->title('Scegli la casella dove incollare l’evento')->send();

            return false;
        }

        $ends = $starts->add($appointment->starts_at->diff($appointment->ends_at));
        $dayEnd = $starts->setTimeFromTimeString(self::DAY_END);

        if ($ends->gt($dayEnd)) {
            Notification::make()->warning()->title('L’evento non ci sta')
                ->body('Dura fino alle '.$ends->format('H:i').', oltre la fine della giornata ('.self::DAY_END.').')->send();

            return false;
        }

        $busy = Appointment::query()
            ->overlapping($starts->utc(), $ends->utc())
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->when($appointment->user_id, fn ($query) => $query->where('user_id', $appointment->user_id))
            ->orderBy('starts_at')
            ->first();

        if ($busy) {
            $from = $busy->starts_at->copy()->setTimezone($tz)->format('H:i');
            $to = $busy->ends_at->copy()->setTimezone($tz)->format('H:i');
            Notification::make()->warning()->title('L’evento non ci sta')
                ->body('Servono le caselle dalle '.$starts->format('H:i').' alle '.$ends->format('H:i').", ma dalle {$from} alle {$to} c’è già un altro evento.")->send();

            return false;
        }

        self::copyAppointment($appointment, $starts, $ends, true);
        Notification::make()->success()->title('Evento incollato')->body($starts->locale('it')->translatedFormat('D j M').', '.$starts->format('H:i').' - '.$ends->format('H:i'))->send();

        return true;
    }

    // ------------------------------------------------------------------
    // Actions
    // ------------------------------------------------------------------

    public function createEventAction(): Action
    {
        return $this->configureEventModal(Action::make('createEvent'))
            ->label('Nuovo evento')
            ->modalHeading('Nuovo evento')
            ->authorize(fn () => auth()->user()->can('create', Appointment::class))
            ->fillForm(function (array $arguments): array {
                $tz = config('gestionale.timezone');
                $next = CarbonImmutable::now($tz)->addMinutes(15 - CarbonImmutable::now($tz)->minute % 15)->second(0);
                $day = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($arguments['start'] ?? ''));
                $start = match (true) {
                    // A day of the month view: that day, at the next quarter of an hour (not midnight UTC).
                    $day => CarbonImmutable::parse($arguments['start'], $tz)->setTime($next->hour, $next->minute),
                    isset($arguments['start']) => CarbonImmutable::parse($arguments['start'])->setTimezone($tz),
                    default => $next,
                };
                $end = isset($arguments['end']) && ! $day ? CarbonImmutable::parse($arguments['end'])->setTimezone($tz) : $start->addHour();

                // A click on a single 15-minute cell proposes one hour.
                if ($end->diffInMinutes($start, true) <= 15) {
                    $end = $start->addHour();
                }

                return [
                    'type' => AppointmentType::Work->value,
                    'status' => AppointmentStatus::Scheduled->value,
                    'user_id' => auth()->id(),
                    'starts_at' => $start->utc()->format('Y-m-d H:i:s'),
                    'ends_at' => $end->utc()->format('Y-m-d H:i:s'),
                    'show_availability' => false,
                ];
            })
            ->action(function (array $data): void {
                $occurrences = $this->createAppointments($data);

                Notification::make()
                    ->success()
                    ->title($occurrences > 1 ? "Creati {$occurrences} eventi" : 'Evento creato')
                    ->send();

                $this->dispatch('gestionale-calendar-refresh');
            });
    }

    public function editEventAction(): Action
    {
        return $this->configureEventModal(Action::make('editEvent'))
            ->modalHeading('Modifica evento')
            ->record(fn (array $arguments) => Appointment::find($arguments['id'] ?? null))
            ->authorize(fn (?Appointment $record) => $record && auth()->user()->can('update', $record))
            ->fillForm(function (Appointment $record): array {
                // Opening the event shows its notes: write it to the access log.
                $record->logView();

                return [
                    ...Arr::only($record->attributesToArray(), [
                        'type', 'status', 'patient_id', 'service_id', 'user_id', 'title', 'color', 'address',
                    ]),
                    'type' => $record->type->value,
                    'status' => $record->status->value,
                    'notes' => $record->notes,
                    'price' => FormHelpers::formatPrice($record->price),
                    'starts_at' => $record->starts_at->format('Y-m-d H:i:s'),
                    'ends_at' => $record->ends_at->format('Y-m-d H:i:s'),
                    'show_availability' => false,
                    'labels' => $record->labels()->pluck('labels.id')->all(),
                ];
            })
            ->action(function (array $data, Appointment $record): void {
                $record->update($this->appointmentAttributes($data));
                $this->syncLabels($record, $data);

                Notification::make()->success()->title('Evento aggiornato')->send();
                $this->dispatch('gestionale-calendar-refresh');
            })
            ->extraModalFooterActions(fn (Action $action) => [
                Action::make('deleteEvent')
                    ->label('Elimina')
                    ->color('danger')
                    ->link()
                    ->requiresConfirmation()
                    ->modalHeading('Eliminare questo evento?')
                    ->modalDescription('L\'evento viene tolto dal calendario.')
                    ->modalSubmitActionLabel('Elimina')
                    ->action(function () use ($action): void {
                        $record = $action->getRecord();
                        $this->authorize('delete', $record);
                        $record->delete();

                        Notification::make()->success()->title('Evento eliminato')->send();
                        $this->dispatch('gestionale-calendar-refresh');
                    })
                    ->cancelParentActions(),
            ]);
    }

    /**
     * "Stampa" in the ⋮ menu: the PDF of the events of a period (CalendarPdf), proposed for the
     * period on screen. Downloaded, written to the access log (it has the names of the patients).
     */
    public function printCalendarAction(): Action
    {
        $date = fn (?string $value) => filled($value) ? CarbonImmutable::parse($value, config('gestionale.timezone'))->startOfDay() : null;

        return Action::make('printCalendar')
            ->label('Stampa')
            ->authorize(fn () => auth()->user()->can('viewAny', Appointment::class))
            ->modalHeading('Stampa calendario')
            ->modalDescription('Genera un PDF con gli appuntamenti del periodo selezionato')
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel('Genera PDF')
            ->modalCancelActionLabel('Annulla')
            ->extraModalWindowAttributes(['class' => 'gest-print-modal'])
            ->fillForm(function (array $arguments): array {
                $tz = config('gestionale.timezone');
                $valid = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v);
                $today = CarbonImmutable::now($tz);

                return [
                    'from' => $valid($arguments['start'] ?? null) ? $arguments['start'] : $today->startOfWeek()->format('Y-m-d'),
                    'to' => $valid($arguments['end'] ?? null) ? $arguments['end'] : $today->endOfWeek()->format('Y-m-d'),
                    'calendar' => 'studio',
                    'professionals' => [],
                ];
            })
            ->schema([
                Grid::make(2)->schema([
                    DatePicker::make('from')
                        ->label('Data inizio')
                        ->required()
                        ->native(false)
                        ->displayFormat('d-m-Y')
                        ->live(),
                    DatePicker::make('to')
                        ->label('Data fine')
                        ->required()
                        ->native(false)
                        ->displayFormat('d-m-Y')
                        ->afterOrEqual('from')
                        ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get, $date): void {
                            $from = $date($get('from'));
                            if ($from && $value && $from->diffInDays($date($value)) + 1 > CalendarPdf::MAX_DAYS) {
                                $fail('Puoi stampare al massimo '.CalendarPdf::MAX_DAYS.' giorni alla volta.');
                            }
                        })
                        ->validationMessages(['after_or_equal' => 'La data di fine non può essere prima della data di inizio.'])
                        ->live(),
                ]),
                Section::make('Filtri')
                    ->collapsible()
                    ->collapsed()
                    ->compact()
                    ->schema([
                        Select::make('calendar')
                            ->label('Calendari')
                            ->options(['studio' => (string) config('gestionale.calendar_name')])
                            ->required()
                            ->selectablePlaceholder(false)
                            ->native(false),
                        Select::make('professionals')
                            ->label('Professionisti')
                            ->multiple()
                            ->options(fn () => self::professionalOptions())
                            ->placeholder('Seleziona professionisti...')
                            ->helperText('Se non ne scegli nessuno, si stampano tutti.')
                            ->native(false),
                    ]),
                Html::make(function (Get $get) use ($date): ?HtmlString {
                    $from = $date($get('from'));
                    $to = $date($get('to'));
                    if (! $from || ! $to || $to->lt($from)) {
                        return null;
                    }
                    $f = fn (CarbonImmutable $d) => $d->locale('it')->translatedFormat('j F Y');
                    $days = $from->diffInDays($to) + 1;

                    return new HtmlString('<div class="gest-print-period"><strong>Periodo selezionato:</strong> Dal '.e($f($from)).' al '.e($f($to)).' ('.$days.($days === 1 ? ' giorno' : ' giorni').')</div>');
                }),
                Html::make(new HtmlString('<p class="gest-print-note"><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.253a.25.25 0 0 1 .244.304l-.459 2.066A1.75 1.75 0 0 0 10.747 15H11a.75.75 0 0 0 0-1.5h-.253a.25.25 0 0 1-.244-.304l.459-2.066A1.75 1.75 0 0 0 9.253 9H9Z" clip-rule="evenodd"/></svg>La generazione del PDF può richiedere alcuni secondi. Non chiudere la finestra.</p>')),
            ])
            ->modalSubmitAction(fn (Action $action) => $action->icon(Heroicon::Printer))
            ->action(function (array $data) use ($date) {
                $from = $date($data['from']);
                $to = $date($data['to']);
                $professionals = array_map('intval', $data['professionals'] ?? []);

                AccessLog::record('calendar_printed', null, ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]);

                $pdf = CalendarPdf::render($from, $to, $professionals);

                return response()->streamDownload(fn () => print ($pdf), CalendarPdf::filename($from, $to), ['Content-Type' => 'application/pdf']);
            });
    }

    /** "Elimina" in the popover of an event. */
    public function removeEventAction(): Action
    {
        return Action::make('removeEvent')
            ->record(fn (array $arguments) => Appointment::find($arguments['id'] ?? null))
            ->authorize(fn (?Appointment $record) => $record && auth()->user()->can('delete', $record))
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading('Eliminare questo evento?')
            ->modalDescription('L\'evento viene tolto dal calendario.')
            ->modalSubmitActionLabel('Elimina')
            ->action(function (Appointment $record): void {
                $record->delete();

                Notification::make()->success()->title('Evento eliminato')->send();
                $this->dispatch('gestionale-calendar-refresh');
            });
    }

    private function configureEventModal(Action $action): Action
    {
        return $action
            ->schema(fn (Action $action) => $this->eventFormSchema($action->getRecord()))
            ->modalWidth(Width::SixExtraLarge)
            ->modalSubmitActionLabel('Salva evento')
            ->modalCancelActionLabel('Annulla')
            ->modalFooterActionsAlignment(Alignment::Between)
            ->extraModalWindowAttributes(['class' => 'gest-event-modal']);
    }

    // ------------------------------------------------------------------
    // Form
    // ------------------------------------------------------------------

    private function eventFormSchema(?Appointment $record): array
    {
        return [
            Hidden::make('service_id'),
            Hidden::make('show_availability')->default(false)->dehydrated(false),

            Grid::make(3)
                ->extraAttributes(['class' => 'gest-event-layout'])
                ->schema([
                    Tabs::make()
                        ->columnSpan(fn (Get $get) => $get('show_availability') ? 2 : 3)
                        ->tabs([
                            Tab::make('Generale')->schema($this->generalTab()),
                            Tab::make('Note')->schema([
                                Textarea::make('notes')
                                    ->hiddenLabel()
                                    ->placeholder('Note interne sull\'evento (cifrate nel database)')
                                    ->rows(12),
                            ]),
                        ]),

                    Group::make($this->availabilityPanel($record))
                        ->visible(fn (Get $get) => (bool) $get('show_availability'))
                        ->extraAttributes(['class' => 'gest-availability-panel']),
                ]),
        ];
    }

    private function generalTab(): array
    {
        return [
            Grid::make(12)->schema([
                Select::make('type')
                    ->label('Tipo')
                    ->options(AppointmentType::class)
                    ->required()
                    ->native(false)
                    ->selectablePlaceholder(false)
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set) => $this->isHoliday($get) && $this->applyHoliday($get, $set))
                    ->columnSpan(3),
                Select::make('status')
                    ->label('Stato')
                    ->options(AppointmentStatus::class)
                    ->required()
                    ->native(false)
                    ->selectablePlaceholder(false)
                    ->columnSpan(3),
                TextEntry::make('calendar_name')
                    ->label('Calendario')
                    ->state(fn () => new HtmlString('<span class="gest-calendar-chip"><span class="gest-color-dot" style="background:#5B82E6"></span>'.e(config('gestionale.calendar_name')).'</span>'))
                    ->columnSpan(6),

                Select::make('patient_id')
                    ->label(FormHelpers::optional('Paziente'))
                    ->placeholder('Cerca paziente...')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => Patient::query()
                        ->where(fn ($q) => $q->where('last_name', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%"))
                        ->orderBy('last_name')->limit(50)->get()
                        ->mapWithKeys(fn (Patient $p) => [$p->id => $p->full_name]))
                    ->getOptionLabelUsing(fn ($value) => Patient::withTrashed()->find($value)?->full_name)
                    ->createOptionForm([
                        Grid::make(2)->schema([
                            TextInput::make('first_name')->label('Nome')->required()->maxLength(255),
                            TextInput::make('last_name')->label('Cognome')->required()->maxLength(255),
                            TextInput::make('mobile')->label(FormHelpers::optional('Cellulare'))->tel()->maxLength(50),
                            TextInput::make('email')->label(FormHelpers::optional('Email'))->email()->maxLength(255),
                        ]),
                    ])
                    // Quick entry: the full registry (fiscal code, address, ...) is completed later from Pazienti.
                    ->createOptionModalHeading('Nuovo paziente')
                    ->createOptionUsing(fn (array $data) => Patient::create($data)->getKey())
                    ->createOptionAction(fn (Action $action) => $action->icon(Heroicon::UserPlus)->color('gray')->tooltip('Nuovo paziente'))
                    ->visible(fn (Get $get) => ! $this->isHoliday($get))
                    ->columnSpan(12),

                ServiceTitleInput::make('title')
                    ->label('Titolo')
                    ->placeholder('Inserisci descrizione servizio')
                    ->required()
                    ->maxLength(255)
                    ->afterStateUpdated(fn (?string $state, Get $get, Set $set) => $this->applyService($state, $get, $set))
                    ->columnSpan(7),
                TextInput::make('price')
                    ->label(FormHelpers::optional('Prezzo'))
                    ->placeholder('0,00')
                    ->suffix('€')
                    ->inputMode('decimal')
                    ->regex(FormHelpers::PRICE_REGEX)
                    ->validationMessages(['regex' => 'Inserisci un importo valido, es. 50,00'])
                    ->columnSpan(3),
                Select::make('color')
                    ->label(new HtmlString('&nbsp;'))
                    ->options(FormHelpers::colorOptions())
                    ->allowHtml()
                    ->native(false)
                    ->placeholder('Colore')
                    ->columnSpan(2),
            ]),

            Section::make('Quando')
                ->key('when')
                ->compact()
                ->afterHeader([
                    Action::make('findAvailability')
                        ->label('Trova disponibilità')
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->color('primary')
                        ->outlined(fn (Get $get) => (bool) $get('show_availability'))
                        ->size('sm')
                        ->action(fn (Get $get, Set $set) => $this->toggleAvailability($get, $set)),
                ])
                ->schema([
                    Grid::make(12)->schema([
                        DateTimePicker::make('starts_at')
                            ->label('Data inizio')
                            ->native(false)
                            ->displayFormat('d-m-Y H:i')
                            ->seconds(false)
                            ->minutesStep(5)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($old, $state, Get $get, Set $set) => $this->isHoliday($get) && $this->dayOf($old) !== $this->dayOf($state)
                                ? $this->applyHoliday($get, $set)
                                : $this->keepDuration($old, $state, $get, $set))
                            ->columnSpan(4),
                        DateTimePicker::make('ends_at')
                            ->label('Data fine')
                            ->native(false)
                            ->displayFormat('d-m-Y H:i')
                            ->seconds(false)
                            ->minutesStep(5)
                            ->required()
                            ->after('starts_at')
                            ->validationMessages(['after' => 'La fine deve essere dopo l\'inizio.'])
                            ->columnSpan(4),
                        Checkbox::make('recurring')
                            ->label('Evento ricorrente')
                            ->live()
                            ->dehydrated()
                            ->visible(fn (?Appointment $record) => $record === null)
                            ->extraFieldWrapperAttributes(['class' => 'gest-recurring-box'])
                            ->columnSpan(4),
                        Select::make('recurrence_frequency')
                            ->label('Si ripete')
                            ->options([
                                'daily' => 'Ogni giorno',
                                'weekly' => 'Ogni settimana',
                                'biweekly' => 'Ogni 2 settimane',
                                'monthly' => 'Ogni mese',
                            ])
                            ->default('weekly')
                            ->native(false)
                            ->required(fn (Get $get) => (bool) $get('recurring'))
                            ->visible(fn (Get $get, ?Appointment $record) => $record === null && $get('recurring'))
                            ->columnSpan(5),
                        DatePicker::make('recurrence_until')
                            ->label('Fino al')
                            ->native(false)
                            ->displayFormat('d-m-Y')
                            ->required(fn (Get $get) => (bool) $get('recurring'))
                            ->visible(fn (Get $get, ?Appointment $record) => $record === null && $get('recurring'))
                            ->columnSpan(4),
                        TextInput::make('address')
                            ->label(FormHelpers::optional('Indirizzo'))
                            ->placeholder('Via Giuseppe Verdi 45, Milano')
                            ->suffixIcon(Heroicon::OutlinedMapPin)
                            ->maxLength(255)
                            ->visible(fn (Get $get) => ! $this->isHoliday($get))
                            ->columnSpan(12),
                    ]),
                ]),

            Section::make('Risorse')
                ->compact()
                ->schema([
                    Select::make('user_id')
                        ->label(FormHelpers::optional('Professionista'))
                        ->options(fn () => $this->professionalOptions())
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(fn (Get $get, Set $set) => $this->isHoliday($get) && $this->applyHoliday($get, $set)),
                    Select::make('labels')
                        ->label(FormHelpers::optional('Etichette'))
                        ->multiple()
                        ->options(fn (?Appointment $record) => self::calendarLabelOptions($record))
                        ->placeholder('Scegli le etichette')
                        ->native(false)
                        ->visible(fn () => (bool) auth()->user()?->can('viewAny', Label::class)),
                ]),
        ];
    }

    private function availabilityPanel(?Appointment $record): array
    {
        return [
            Section::make('Trova disponibilità')
                ->icon(Heroicon::OutlinedMagnifyingGlass)
                ->compact()
                ->afterHeader([
                    Action::make('closeAvailability')
                        ->iconButton()
                        ->icon(Heroicon::OutlinedChevronDoubleRight)
                        ->color('gray')
                        ->tooltip('Chiudi')
                        ->action(fn (Set $set) => $set('show_availability', false)),
                ])
                ->schema([
                    Select::make('av_service')
                        ->label('Prestazione')
                        ->placeholder('Prestazione o titolo')
                        ->options(fn () => Service::active()->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->live()
                        ->dehydrated(false)
                        ->afterStateUpdated(function ($state, Set $set) {
                            $minutes = Service::find($state)?->duration_minutes;
                            if ($minutes) {
                                $set('av_duration', in_array($minutes, self::DURATIONS, true) ? (string) $minutes : 'other');
                                $set('av_duration_custom', $minutes);
                            }
                        }),
                    ToggleButtons::make('av_duration')
                        ->label('Durata (in minuti)')
                        // Built with "+" on purpose: spreading would renumber the integer keys (15 => 0, 30 => 1, ...).
                        ->options(collect(self::DURATIONS)->mapWithKeys(fn (int $m) => [$m => (string) $m])->all() + ['other' => 'Altro'])
                        ->inline()
                        ->live()
                        ->dehydrated(false),
                    TextInput::make('av_duration_custom')
                        ->label('Minuti')
                        ->integer()
                        ->minValue(5)
                        ->maxValue(600)
                        ->live(debounce: 500)
                        ->dehydrated(false)
                        ->visible(fn (Get $get) => $get('av_duration') === 'other'),
                    Grid::make(2)->schema([
                        Select::make('av_professional')
                            ->label('Professionista')
                            ->options(fn () => $this->professionalOptions())
                            ->placeholder('Tutti')
                            ->native(false)
                            ->live()
                            ->dehydrated(false),
                        Select::make('av_days')
                            ->label('Quando')
                            ->options([7 => 'Prossimi 7 giorni', 14 => 'Prossimi 14 giorni', 30 => 'Prossimi 30 giorni'])
                            ->default(14)
                            ->selectablePlaceholder(false)
                            ->native(false)
                            ->live()
                            ->dehydrated(false),
                    ]),
                    ToggleButtons::make('av_weekdays')
                        ->hiddenLabel()
                        ->options(['all' => 'Tutti i giorni', 'weekdays' => 'Lun - Ven', 'weekend' => 'Sab - Dom'])
                        ->default('all')
                        ->inline()
                        ->grouped()
                        ->live()
                        ->dehydrated(false),
                    ToggleButtons::make('av_group')
                        ->label('Raggruppa per')
                        ->options(['day' => 'Giorno', 'professional' => 'Professionista'])
                        ->default('day')
                        ->inline()
                        ->grouped()
                        ->live()
                        ->dehydrated(false),
                    View::make('filament.gestionale.availability-slots')
                        ->viewData(fn (Get $get) => $this->availabilityData($get, $record)),
                ]),
        ];
    }

    // ------------------------------------------------------------------
    // Form behaviour
    // ------------------------------------------------------------------

    /** When the title is a service of the price list, copy its price, colour and duration. */
    private function applyService(?string $title, Get $get, Set $set): void
    {
        $service = filled($title) ? Service::active()->where('name', trim($title))->first() : null;

        $set('service_id', $service?->id);

        if (! $service) {
            return;
        }

        $set('price', FormHelpers::formatPrice($service->price));

        if ($service->color) {
            $set('color', $service->color);
        }

        if ($service->duration_minutes && filled($get('starts_at'))) {
            $set('ends_at', CarbonImmutable::parse($get('starts_at'))->addMinutes($service->duration_minutes)->format('Y-m-d H:i:s'));
        }

        $set('av_service', $service->id);
        $set('av_duration', in_array($service->duration_minutes, self::DURATIONS, true) ? (string) $service->duration_minutes : 'other');
        $set('av_duration_custom', $service->duration_minutes);
    }

    private function isHoliday(Get $get): bool
    {
        $type = $get('type');

        return ($type instanceof AppointmentType ? $type->value : $type) === AppointmentType::Holiday->value;
    }

    /** Day of a form date (the form state is in the practice time zone). */
    private function dayOf(?string $value): ?string
    {
        return filled($value) ? CarbonImmutable::parse($value)->toDateString() : null;
    }

    /**
     * "Ferie": the event covers the whole working day of the professional on the day of its start
     * (from the start of the first range to the end of the last one, Impostazioni > Collaboratori >
     * Orario Lavorativo). On a day off it uses the widest working day of the week.
     */
    private function applyHoliday(Get $get, Set $set): bool
    {
        $tz = config('gestionale.timezone');
        $day = filled($get('starts_at'))
            ? CarbonImmutable::parse($get('starts_at'), $tz)->startOfDay()
            : CarbonImmutable::now($tz)->startOfDay();

        $hours = GestionaleMember::workingHoursFor((int) ($get('user_id') ?: auth()->id()));
        $ranges = $hours[$day->isoWeekday()] ?? [];
        if ($ranges === []) {
            $ranges = array_merge(...array_values($hours)) ?: [['09:00', '18:00']];
        }

        $toMinutes = fn (string $time) => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
        $from = min(array_map(fn (array $r) => $toMinutes($r[0]), $ranges));
        $to = max(array_map(fn (array $r) => $toMinutes($r[1]), $ranges));

        // The form shows Rome time, but $set() takes UTC (the date picker converts it).
        $set('starts_at', $day->addMinutes($from)->utc()->format('Y-m-d H:i:s'));
        $set('ends_at', $day->addMinutes($to)->utc()->format('Y-m-d H:i:s'));
        $set('patient_id', null);
        $set('address', null);

        if (blank($get('title'))) {
            $set('title', AppointmentType::Holiday->getLabel());
        }

        return true;
    }

    /** Moving the start keeps the same duration. */
    private function keepDuration(?string $old, ?string $new, Get $get, Set $set): void
    {
        if (blank($old) || blank($new) || blank($get('ends_at'))) {
            return;
        }

        $minutes = CarbonImmutable::parse($old)->diffInMinutes(CarbonImmutable::parse($get('ends_at')), false);

        if ($minutes > 0) {
            $set('ends_at', CarbonImmutable::parse($new)->addMinutes((int) $minutes)->format('Y-m-d H:i:s'));
        }
    }

    private function toggleAvailability(Get $get, Set $set): void
    {
        $open = ! $get('show_availability');
        $set('show_availability', $open);

        if (! $open) {
            return;
        }

        // The panel was hidden while the form was filled, so its defaults were not applied.
        if (blank($get('av_duration'))) {
            // Start from the length of the event being edited.
            $minutes = (filled($get('starts_at')) && filled($get('ends_at')))
                ? (int) CarbonImmutable::parse($get('starts_at'))->diffInMinutes(CarbonImmutable::parse($get('ends_at')), true)
                : 60;
            $minutes = $minutes > 0 ? $minutes : 60;

            $set('av_duration', in_array($minutes, self::DURATIONS, true) ? (string) $minutes : 'other');
            $set('av_duration_custom', $minutes);
        }

        if (blank($get('av_service'))) {
            $set('av_service', $get('service_id'));
        }

        if (blank($get('av_professional'))) {
            $set('av_professional', $get('user_id'));
        }

        foreach (['av_days' => 14, 'av_weekdays' => 'all', 'av_group' => 'day'] as $field => $default) {
            if (blank($get($field))) {
                $set($field, $default);
            }
        }
    }

    /**
     * Free slots for the availability panel, already grouped for the view.
     */
    private function availabilityData(Get $get, ?Appointment $record): array
    {
        $duration = $get('av_duration') === 'other' ? (int) $get('av_duration_custom') : (int) $get('av_duration');
        $professionals = $this->professionalOptions();
        $ids = filled($get('av_professional')) ? [(int) $get('av_professional')] : array_keys($professionals);
        $weekdays = match ($get('av_weekdays')) {
            'weekdays' => [1, 2, 3, 4, 5],
            'weekend' => [6, 7],
            default => [1, 2, 3, 4, 5, 6, 7],
        };
        $tz = config('gestionale.timezone');

        $slots = app(AvailabilityFinder::class)->find(
            durationMinutes: $duration,
            professionalIds: $ids,
            fromDay: CarbonImmutable::now($tz),
            days: (int) ($get('av_days') ?: 14),
            weekdays: $weekdays,
            ignoreAppointmentId: $record?->id,
        );

        $currentUser = (int) $get('user_id');
        // $get() returns dates already cast back to UTC.
        $selectedStart = filled($get('starts_at'))
            ? CarbonImmutable::parse($get('starts_at'), 'UTC')->setTimezone($tz)->format('Y-m-d H:i')
            : null;

        $toButton = fn (array $slot, ?int $professionalId = null) => [
            'label' => $slot['start']->format('H:i'),
            'start' => $slot['start']->format('Y-m-d H:i:s'),
            'end' => $slot['end']->format('Y-m-d H:i:s'),
            'professional' => $professionalId
                ?? (in_array($currentUser, $slot['professional_ids'], true) ? $currentUser : $slot['professional_ids'][0]),
            'selected' => $selectedStart === $slot['start']->format('Y-m-d H:i'),
        ];

        $byDay = fn (Collection $daySlots, ?int $professionalId = null) => $daySlots
            ->groupBy(fn ($slot) => $slot['start']->toDateString())
            ->map(fn (Collection $items) => [
                'label' => $this->dayLabel($items->first()['start']),
                'slots' => $items->map(fn ($slot) => $toButton($slot, $professionalId))->values()->all(),
            ])
            ->values()
            ->all();

        $groups = $get('av_group') === 'professional'
            ? collect($ids)->map(fn (int $id) => [
                'label' => $professionals[$id] ?? 'Professionista',
                'days' => $byDay($slots->filter(fn ($slot) => in_array($id, $slot['professional_ids'], true)), $id),
            ])->all()
            : [['label' => null, 'days' => $byDay($slots)]];

        return [
            'ready' => $duration >= 5,
            'total' => $slots->count(),
            'groups' => $groups,
        ];
    }

    private function dayLabel(CarbonImmutable $day): string
    {
        $today = CarbonImmutable::now($day->timezone)->startOfDay();
        $date = $day->locale('it')->translatedFormat('j M');

        return match (true) {
            $day->isSameDay($today) => "Oggi {$date}",
            $day->isSameDay($today->addDay()) => "Domani {$date}",
            default => Str::ucfirst($day->locale('it')->translatedFormat('D')).' '.$date,
        };
    }

    /** The active labels of the calendar, and the ones the event already has: id => name. */
    public static function calendarLabelOptions(?Appointment $record = null): array
    {
        $labels = Label::forCalendar();
        if ($record) {
            $labels = $labels->merge($record->labels)->unique('id');
        }

        return $labels->pluck('name', 'id')->all();
    }

    /** @return array<int, string> */
    /** The health professionals of the practice: id => name (or email). */
    public static function professionalOptions(): array
    {
        return User::healthProfessionals()
            ->with('gestionaleMember')
            ->get()
            ->mapWithKeys(fn (User $user) => [$user->id => $user->gestionaleMember?->fullName() ?: $user->email])
            ->sort()
            ->all();
    }

    /** Own colour of the event, else the colour of its professional (Impostazioni > Collaboratori). */
    public static function eventColor(Appointment $appointment): string
    {
        return $appointment->color
            ?? ($appointment->type === AppointmentType::Holiday ? '#E0E0E0' : null)
            ?? $appointment->professional?->gestionaleMember?->color
            ?? '#A8B8F8';
    }

    // ------------------------------------------------------------------
    // Saving
    // ------------------------------------------------------------------

    private function appointmentAttributes(array $data): array
    {
        return [
            'type' => $data['type'],
            'status' => $data['status'],
            'patient_id' => $data['patient_id'] ?? null,
            'service_id' => $data['service_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'title' => trim($data['title']),
            'price' => FormHelpers::parsePrice($data['price'] ?? null),
            'color' => $data['color'] ?? null,
            'starts_at' => CarbonImmutable::parse($data['starts_at']),
            'ends_at' => CarbonImmutable::parse($data['ends_at']),
            'address' => $data['address'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    /** The labels chosen in the form (only labels of the calendar; untouched for who cannot see them). */
    private function syncLabels(Appointment $appointment, array $data): void
    {
        if (! array_key_exists('labels', $data) || ! auth()->user()?->can('viewAny', Label::class)) {
            return;
        }
        $ids = Label::query()->ofType(Label::CALENDAR)->whereKey(array_map('intval', Arr::wrap($data['labels'])))->pluck('id');
        $appointment->labels()->sync($ids);
    }

    /** Creates the event, and its repetitions when it is recurring. Returns how many were created. */
    private function createAppointments(array $data): int
    {
        $attributes = $this->appointmentAttributes($data);

        if (empty($data['recurring']) || blank($data['recurrence_until'] ?? null)) {
            $this->syncLabels(Appointment::create($attributes), $data);

            return 1;
        }

        $tz = config('gestionale.timezone');
        $group = (string) Str::uuid();
        $start = $attributes['starts_at']->setTimezone($tz);
        $length = $attributes['starts_at']->diffInMinutes($attributes['ends_at'], true);
        $until = CarbonImmutable::parse($data['recurrence_until'], $tz)->endOfDay();
        $count = 0;

        for ($i = 0; $count < self::MAX_OCCURRENCES; $i++) {
            $occurrence = match ($data['recurrence_frequency']) {
                'daily' => $start->addDays($i),
                'biweekly' => $start->addWeeks(2 * $i),
                'monthly' => $start->addMonthsNoOverflow($i),
                default => $start->addWeeks($i),
            };

            if ($occurrence->gt($until)) {
                break;
            }

            $this->syncLabels(Appointment::create([
                ...$attributes,
                'starts_at' => $occurrence->utc(),
                'ends_at' => $occurrence->addMinutes($length)->utc(),
                'recurrence_group' => $group,
            ]), $data);
            $count++;
        }

        return $count;
    }
}
