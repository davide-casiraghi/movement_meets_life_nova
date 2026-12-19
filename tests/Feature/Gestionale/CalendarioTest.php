<?php

namespace Tests\Feature\Gestionale;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\VatCode;
use App\Filament\Pages\Calendario;
use App\Models\AccessLog;
use App\Models\GestionaleMember;
use App\Models\Label;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CalendarioTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));
        \Filament\Support\Facades\FilamentTimezone::set('Europe/Rome');

        // Monday 30 November 2026, 08:00 in Rome (07:00 UTC)
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-30 08:00', 'Europe/Rome'));

        config(['gestionale.working_hours' => [
            1 => [['09:00', '13:00']], 2 => [['09:00', '13:00']], 3 => [], 4 => [], 5 => [], 6 => [], 7 => [],
        ]]);

        $this->pro = User::factory()->create(['email' => 'fisio@example.test']);
        $this->pro->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($this->pro);

        Service::factory()->create(['name' => 'Terapia manuale', 'price' => '50.00', 'duration_minutes' => 30, 'color' => Service::COLORS[6], 'vat_code' => VatCode::N4]);
        Service::factory()->create(['name' => 'Vecchio servizio', 'archived_at' => now()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    #[Test]
    public function thePageRendersAndOnlyPhysiotherapistsCanOpenIt(): void
    {
        Livewire::test(Calendario::class)->assertOk()->assertSee('Aggiungi collega');

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->actingAs($admin)->get(Calendario::getUrl())->assertForbidden();
    }

    #[Test]
    public function theTitleMenuOffersTheActiveServicesOfThePriceList(): void
    {
        Livewire::test(Calendario::class)
            ->mountAction('createEvent')
            ->assertMountedActionModalSee('Terapia manuale')
            ->assertMountedActionModalSee('50,00 €')
            ->assertMountedActionModalSee('(30min)')
            ->assertMountedActionModalDontSee('Vecchio servizio');
    }

    #[Test]
    public function aHolidayCoversTheWorkingDayAndHasNoPatientOrAddress(): void
    {
        GestionaleMember::create(['user_id' => $this->pro->id, 'role' => GestionaleMember::OWNER, 'working_hours' => [
            1 => [['08:30', '12:00'], ['15:00', '19:15']], 2 => [['10:00', '14:00']], 3 => [], 4 => [], 5 => [], 6 => [], 7 => [],
        ]]);
        $patient = Patient::factory()->create();

        Livewire::test(Calendario::class)
            ->mountAction('createEvent', ['start' => '2026-11-30T16:00:00+01:00', 'end' => '2026-11-30T17:00:00+01:00'])
            ->setActionData(['patient_id' => $patient->id, 'address' => 'Via Verdi 1'])
            ->assertActionDataSet(['patient_id' => $patient->id])
            ->setActionData(['type' => AppointmentType::Holiday->value])
            // Monday: from the start of the first range to the end of the last one
            ->assertSet('mountedActions.0.data.starts_at', '2026-11-30 08:30:00')
            ->assertSet('mountedActions.0.data.ends_at', '2026-11-30 19:15:00')
            ->assertSet('mountedActions.0.data.title', 'Ferie')
            ->assertSet('mountedActions.0.data.patient_id', null)
            ->assertFormFieldHidden('patient_id', 'mountedActionSchema0')
            ->assertSet('mountedActions.0.data.address', null)
            // Another day: its own working day
            ->setActionData(['starts_at' => '2026-12-01 08:30:00'])
            ->assertSet('mountedActions.0.data.starts_at', '2026-12-01 10:00:00')
            ->assertSet('mountedActions.0.data.ends_at', '2026-12-01 14:00:00')
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $event = Appointment::sole();
        $this->assertSame(AppointmentType::Holiday, $event->type);
        $this->assertNull($event->patient_id);
        $this->assertNull($event->address);
        $this->assertSame('2026-12-01 09:00:00', $event->starts_at->format('Y-m-d H:i:s')); // UTC
        $this->assertSame('2026-12-01 13:00:00', $event->ends_at->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function aDayOfTheMonthViewStartsTheEventThatDayAtTheNextQuarterOfAnHour(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-19 12:07', 'Europe/Rome'));

        // "Nuovo evento" (or a double click) on the day 30 of the month view: not at midnight UTC.
        Livewire::test(Calendario::class)
            ->mountAction('createEvent', ['start' => '2026-12-30'])
            ->assertSet('mountedActions.0.data.starts_at', '2026-12-30 12:15:00')
            ->assertSet('mountedActions.0.data.ends_at', '2026-12-30 13:15:00');
    }

    #[Test]
    public function choosingAServiceFillsPriceColourAndEndAndTheEventIsSavedInUtc(): void
    {
        $patient = Patient::factory()->create();

        Livewire::test(Calendario::class)
            ->mountAction('createEvent', ['start' => '2026-12-01T10:00:00+01:00', 'end' => '2026-12-01T10:15:00+01:00'])
            // Form state is in Rome time
            ->assertSet('mountedActions.0.data.starts_at', '2026-12-01 10:00:00')
            ->assertSet('mountedActions.0.data.ends_at', '2026-12-01 11:00:00')
            ->setActionData(['title' => 'Terapia manuale'])
            ->assertSet('mountedActions.0.data.price', '50,00')
            ->assertSet('mountedActions.0.data.color', Service::COLORS[6])
            ->assertSet('mountedActions.0.data.ends_at', '2026-12-01 10:30:00')
            ->setActionData(['patient_id' => $patient->id])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $event = Appointment::sole();
        $this->assertSame('2026-12-01 09:00:00', $event->starts_at->format('Y-m-d H:i:s')); // UTC
        $this->assertSame('2026-12-01 09:30:00', $event->ends_at->format('Y-m-d H:i:s'));
        $this->assertSame('50.00', $event->price);
        $this->assertSame($this->pro->id, $event->user_id);
        $this->assertNotNull($event->service_id);
        $this->assertDatabaseHas('access_logs', ['event' => 'created', 'subject_id' => $event->id]);
    }

    #[Test]
    public function findAvailabilityShowsTheFreeSlotsAndAClickSetsTheTime(): void
    {
        Appointment::factory()->create([
            'user_id' => $this->pro->id,
            'starts_at' => CarbonImmutable::parse('2026-11-30 09:00', 'Europe/Rome')->utc(),
            'ends_at' => CarbonImmutable::parse('2026-11-30 12:10', 'Europe/Rome')->utc(),
        ]);

        Livewire::test(Calendario::class)
            ->mountAction('createEvent', ['start' => '2026-12-01T10:00:00+01:00', 'end' => '2026-12-01T10:30:00+01:00'])
            ->assertMountedActionModalDontSee('Raggruppa per')
            ->callAction(TestAction::make('findAvailability')->schemaComponent('when', schema: 'mountedActionSchema0'))
            ->assertSet('mountedActions.0.data.show_availability', true)
            ->assertSet('mountedActions.0.data.av_duration', '30')
            ->assertMountedActionModalSee('Raggruppa per')
            ->assertMountedActionModalSee('Oggi 30 nov')
            ->assertMountedActionModalSee('12:10')          // right after the existing appointment
            ->assertMountedActionModalSee('Domani 1 dic')
            // a click on a slot
            ->call('pickAvailabilitySlot', '2026-12-01 09:00:00', '2026-12-01 09:30:00', $this->pro->id)
            ->assertSet('mountedActions.0.data.starts_at', '2026-12-01 09:00:00')
            ->assertSet('mountedActions.0.data.ends_at', '2026-12-01 09:30:00')
            ->assertSet('mountedActions.0.data.av_days', 14)
            ->assertSet('mountedActions.0.data.av_group', 'day')
            ->setActionData(['title' => 'Prima visita'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertSame('2026-12-01 08:00:00', Appointment::where('title', 'Prima visita')->sole()->starts_at->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function recurringEventsCreateOneEventPerOccurrence(): void
    {
        Livewire::test(Calendario::class)
            ->mountAction('createEvent', ['start' => '2026-12-01T10:00:00+01:00', 'end' => '2026-12-01T11:00:00+01:00'])
            ->setActionData([
                'title' => 'Ciclo di trattamenti',
                'recurring' => true,
                'recurrence_frequency' => 'weekly',
                'recurrence_until' => '2026-12-22',
            ])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $events = Appointment::orderBy('starts_at')->get();
        $this->assertCount(4, $events);
        $this->assertSame(1, $events->pluck('recurrence_group')->unique()->count());
        $this->assertSame('2026-12-22 09:00:00', $events->last()->starts_at->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function editingDeletingAndMovingEvents(): void
    {
        $event = Appointment::factory()->create([
            'user_id' => $this->pro->id,
            'title' => 'TENS',
            'notes' => 'Nota riservata',
            'starts_at' => CarbonImmutable::parse('2026-12-01 10:00', 'Europe/Rome')->utc(),
            'ends_at' => CarbonImmutable::parse('2026-12-01 10:30', 'Europe/Rome')->utc(),
        ]);

        Livewire::test(Calendario::class)
            ->mountAction('editEvent', ['id' => $event->id])
            ->assertSet('mountedActions.0.data.title', 'TENS')
            ->assertSet('mountedActions.0.data.notes', 'Nota riservata')
            ->assertSet('mountedActions.0.data.starts_at', '2026-12-01 10:00:00')
            ->setActionData(['status' => AppointmentStatus::Confirmed->value])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertSame(AppointmentStatus::Confirmed, $event->fresh()->status);
        $this->assertDatabaseHas('access_logs', ['event' => 'viewed', 'subject_id' => $event->id, 'subject_type' => $event->getMorphClass()]);

        Livewire::test(Calendario::class)->call('moveEvent', $event->id, '2026-12-01T11:00:00+01:00', '2026-12-01T11:45:00+01:00');
        $this->assertSame('2026-12-01 10:00:00', $event->fresh()->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-01 10:45:00', $event->fresh()->ends_at->format('Y-m-d H:i:s'));

        Livewire::test(Calendario::class)
            ->mountAction('editEvent', ['id' => $event->id])
            ->callAction(TestAction::make('deleteEvent'));
        $this->assertSoftDeleted($event);
    }

    #[Test]
    public function getEventsReturnsTheWeekInRomeTimeAndHidesCancelledOnes(): void
    {
        $patient = Patient::factory()->create(['first_name' => 'Maria', 'last_name' => 'Rossi']);
        GestionaleMember::create(['user_id' => $this->pro->id, 'role' => GestionaleMember::OWNER, 'first_name' => 'Luca', 'last_name' => 'Bianchi']);
        Appointment::factory()->create([
            'patient_id' => $patient->id,
            'title' => 'Terapia manuale',
            'user_id' => $this->pro->id,
            'status' => AppointmentStatus::Scheduled,
            'starts_at' => CarbonImmutable::parse('2026-12-01 10:00', 'Europe/Rome')->utc(),
            'ends_at' => CarbonImmutable::parse('2026-12-01 10:30', 'Europe/Rome')->utc(),
        ]);
        Appointment::factory()->create(['status' => AppointmentStatus::Cancelled]);

        $events = Livewire::test(Calendario::class)
            ->instance()
            ->getEvents('2026-11-30T00:00:00+01:00', '2026-12-07T00:00:00+01:00');

        $this->assertCount(1, $events);
        $this->assertSame('Rossi Maria · Terapia manuale', $events[0]['title']);
        $this->assertSame('2026-12-01T10:00:00+01:00', $events[0]['start']);

        // Hover tooltip
        $this->assertSame([
            'heading' => 'Rossi Maria',
            'time' => '10:00-10:30',
            'title' => 'Terapia manuale',
            'calendar' => config('gestionale.calendar_name'),
            'professional' => 'Luca Bianchi',
            'status' => 'programmato',
        ], $events[0]['extendedProps']['tooltip']);
    }

    #[Test]
    public function theFiltersOfTheCalendarChooseTheEvents(): void
    {
        $other = User::factory()->create();
        $other->assignRole(User::PHYSIOTHERAPIST_ROLE);
        GestionaleMember::create(['user_id' => $other->id, 'role' => GestionaleMember::COLLABORATOR, 'accepted_at' => now(), 'first_name' => 'Anna', 'last_name' => 'Verdi', 'color' => GestionaleMember::COLORS[2]]);
        $sport = Label::create(['name' => 'Sportivi', 'type' => Label::CALENDAR]);
        $at = fn (string $time) => ['starts_at' => CarbonImmutable::parse("2026-12-01 {$time}", 'Europe/Rome')->utc(), 'ends_at' => CarbonImmutable::parse("2026-12-01 {$time}", 'Europe/Rome')->addMinutes(30)->utc()];

        $mine = Appointment::factory()->create(['title' => 'Mio', 'user_id' => $this->pro->id, 'color' => Service::COLORS[1], 'status' => AppointmentStatus::Scheduled, 'type' => AppointmentType::Work, ...$at('09:00')]);
        $hers = Appointment::factory()->create(['title' => 'Suo', 'user_id' => $other->id, 'color' => null, 'status' => AppointmentStatus::Completed, 'type' => AppointmentType::Work, ...$at('10:00')]);
        $nobody = Appointment::factory()->create(['title' => 'Nessuno', 'patient_id' => null, 'user_id' => null, 'color' => null, 'status' => AppointmentStatus::Scheduled, 'type' => AppointmentType::Other, ...$at('11:00')]);
        $cancelled = Appointment::factory()->create(['title' => 'Annullato', 'patient_id' => null, 'user_id' => $this->pro->id, 'status' => AppointmentStatus::Cancelled, 'type' => AppointmentType::Work, ...$at('12:00')]);
        $hers->labels()->attach($sport);

        $page = Livewire::test(Calendario::class)
            ->assertSee(['Filtri calendario', 'Membri dello staff', 'Colore evento', 'Blu lavanda', 'Stato evento', 'Tipo evento', 'Sportivi', 'Anna Verdi'])
            ->instance();
        $titles = fn (array $filters) => collect($page->getEvents('2026-11-30T00:00:00+01:00', '2026-12-07T00:00:00+01:00', $filters))
            ->map(fn (array $e) => $e['extendedProps']['tooltip']['title'])->sort()->values()->all();

        $this->assertSame(['Mio', 'Nessuno', 'Suo'], $titles([]));
        $this->assertSame([], $titles(['calendar' => false]));
        // The events without a professional stay with any member of the staff.
        $this->assertSame(['Nessuno', 'Suo'], $titles(['professionals' => [(string) $other->id]]));
        // The colour shown: its own, else the one of the professional.
        $this->assertSame(['Mio'], $titles(['colors' => [Service::COLORS[1]]]));
        $this->assertSame(['Suo'], $titles(['colors' => [GestionaleMember::COLORS[2]]]));
        $this->assertSame(['Suo'], $titles(['labels' => [(string) $sport->id]]));
        $this->assertSame(['Annullato', 'Suo'], $titles(['statuses' => ['cancelled', 'completed']]));
        $this->assertSame(['Nessuno'], $titles(['types' => ['other']]));
        $this->assertSame(['Mio'], $titles(['types' => ['work'], 'statuses' => ['scheduled']]));
        $this->assertSame(['Mio', 'Nessuno', 'Suo'], $titles(['statuses' => ['nonsense'], 'types' => ['x']]));
    }

    #[Test]
    public function theCalendarIsPrintedAsAPdf(): void
    {
        $patient = Patient::factory()->create(['first_name' => 'Luca', 'last_name' => 'Bianchi']);
        $at = fn (string $day) => ['starts_at' => CarbonImmutable::parse("{$day} 10:15", 'Europe/Rome')->utc(), 'ends_at' => CarbonImmutable::parse("{$day} 10:45", 'Europe/Rome')->utc()];
        Appointment::factory()->create(['patient_id' => $patient->id, 'title' => 'Terapia manuale', 'user_id' => $this->pro->id, 'status' => AppointmentStatus::Scheduled, ...$at('2026-12-08')]);

        $this->assertSame('Dal 7 al 13 Dicembre 2026', \App\Services\Gestionale\CalendarPdf::period(CarbonImmutable::parse('2026-12-07'), CarbonImmutable::parse('2026-12-13')));
        $this->assertSame('Dal 28 Dicembre 2026 al 3 Gennaio 2027', \App\Services\Gestionale\CalendarPdf::period(CarbonImmutable::parse('2026-12-28'), CarbonImmutable::parse('2027-01-03')));

        Livewire::test(Calendario::class)
            ->assertSee(['Altre azioni', 'Stampa'])
            ->mountAction('printCalendar', ['start' => '2026-12-07', 'end' => '2026-12-13'])
            ->assertActionDataSet(['from' => '2026-12-07', 'to' => '2026-12-13', 'calendar' => 'studio'])
            ->assertMountedActionModalSee(['Stampa calendario', 'Periodo selezionato:', 'Dal 7 dicembre 2026 al 13 dicembre 2026 (7 giorni)', 'Non chiudere la finestra.'])
            ->setActionData(['to' => '2026-12-01'])
            ->callMountedAction()
            ->assertHasActionErrors(['to'])
            ->setActionData(['to' => '2027-03-01'])
            ->callMountedAction()
            ->assertHasActionErrors(['to'])
            ->setActionData(['to' => '2026-12-13'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertFileDownloaded('calendario-2026-12-07-2026-12-13.pdf');

        $this->assertDatabaseHas('access_logs', ['event' => 'calendar_printed', 'user_id' => $this->pro->id]);
        $this->assertStringStartsWith('%PDF', \App\Services\Gestionale\CalendarPdf::render(CarbonImmutable::parse('2026-12-07'), CarbonImmutable::parse('2027-01-10')));
    }

    #[Test]
    public function anEventGetsTheLabelsOfTheCalendar(): void
    {
        $sport = Label::create(['name' => 'Sportivi', 'type' => Label::CALENDAR]);
        $patientLabel = Label::create(['name' => 'Sclerosi', 'type' => Label::PATIENT]);

        // Only the labels of the calendar can be chosen.
        Livewire::test(Calendario::class)
            ->mountAction('createEvent', ['start' => '2026-12-01T10:00:00+01:00', 'end' => '2026-12-01T11:00:00+01:00'])
            ->setActionData(['title' => 'Valutazione', 'labels' => [$patientLabel->id]])
            ->callMountedAction()
            ->assertHasActionErrors(['labels.0'])
            ->setActionData(['labels' => [$sport->id]])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $event = Appointment::sole();
        $this->assertSame([$sport->id], $event->labels()->pluck('labels.id')->all());

        Livewire::test(Calendario::class)
            ->mountAction('editEvent', ['id' => $event->id])
            ->assertSet('mountedActions.0.data.labels', [$sport->id])
            ->setActionData(['labels' => []])
            ->callMountedAction()
            ->assertHasNoActionErrors();
        $this->assertSame(0, $event->labels()->count());
    }

    #[Test]
    public function movingTheStartKeepsTheDurationAndTheChosenSlotIsHighlighted(): void
    {
        Livewire::test(Calendario::class)
            ->mountAction('createEvent', ['start' => '2026-12-01T10:00:00+01:00', 'end' => '2026-12-01T11:30:00+01:00'])
            ->set('mountedActions.0.data.starts_at', '2026-12-01 12:00:00')
            ->assertSet('mountedActions.0.data.ends_at', '2026-12-01 13:30:00')
            ->callAction(TestAction::make('findAvailability')->schemaComponent('when', schema: 'mountedActionSchema0'))
            ->call('pickAvailabilitySlot', '2026-12-01 09:30:00', '2026-12-01 11:00:00', $this->pro->id)
            ->assertMountedActionModalSeeHtml('gest-slot gest-slot-selected">09:30<');
    }

    #[Test]
    public function clickingAnEventShowsItsDetailsAndLetsMarkItPaid(): void
    {
        $patient = Patient::factory()->create(['first_name' => 'Luca', 'last_name' => 'Bianchi']);
        $event = Appointment::factory()->create([
            'user_id' => $this->pro->id,
            'patient_id' => $patient->id,
            'title' => 'Terapia manuale',
            'price' => '50.00',
            'paid' => false,
            'color' => '#22C3CF',
            'status' => AppointmentStatus::Scheduled->value,
            'starts_at' => CarbonImmutable::parse('2026-12-01 10:15', 'Europe/Rome')->utc(),
            'ends_at' => CarbonImmutable::parse('2026-12-01 10:45', 'Europe/Rome')->utc(),
        ]);

        $page = Livewire::test(Calendario::class)->assertSee(['Duplica', 'Programma Eventi', 'Cartella', 'In carico a']);
        $details = $page->instance()->eventDetails($event->id);

        $this->assertSame('Terapia manuale', $details['title']);
        $this->assertSame('1 dic 2026', $details['day']);
        $this->assertSame('10:15 - 10:45', $details['time']);
        $this->assertSame('50,00 €', $details['price']);
        $this->assertFalse($details['paid']);
        $this->assertSame('Bianchi Luca', $details['patient']['name']);
        $this->assertStringEndsWith('/gestionale/pazienti/'.$patient->id, $details['patient']['url']);
        $this->assertSame('fisio@example.test', $details['professional']);
        $this->assertSame('Programmato', $details['status']);
        $this->assertDatabaseHas('access_logs', ['event' => 'viewed', 'subject_id' => $event->id, 'subject_type' => $event->getMorphClass()]);

        $page->call('setEventPaid', $event->id, true);
        $this->assertTrue($event->fresh()->paid);

        $page->mountAction('removeEvent', ['id' => $event->id])->callMountedAction();
        $this->assertSoftDeleted($event);
    }

    #[Test]
    public function aCopiedEventIsPastedOnTheSelectedCellIfItFits(): void
    {
        $event = Appointment::factory()->create([
            'user_id' => $this->pro->id, 'patient_id' => Patient::factory()->create()->id, 'title' => 'Terapia manuale',
            'notes' => 'Nota', 'status' => AppointmentStatus::Completed->value, 'paid' => true,
            'starts_at' => CarbonImmutable::parse('2026-12-01 10:15', 'Europe/Rome')->utc(),
            'ends_at' => CarbonImmutable::parse('2026-12-01 11:00', 'Europe/Rome')->utc(),
        ]);
        $page = Livewire::test(Calendario::class);

        // On a time cell (sent as ISO, as the browser does): same duration, scheduled, not paid, with the notes.
        $page->call('pasteEvent', $event->id, CarbonImmutable::parse('2026-12-03 09:00', 'Europe/Rome')->toIso8601String())
            ->assertReturned(true)->assertNotified('Evento incollato');
        $copy = Appointment::whereKeyNot($event->id)->sole();
        $this->assertSame(['2026-12-03 08:00', '2026-12-03 08:45'], [$copy->starts_at->format('Y-m-d H:i'), $copy->ends_at->format('Y-m-d H:i')]); // UTC
        $this->assertSame(['Terapia manuale', 'Nota', false, AppointmentStatus::Scheduled], [$copy->title, $copy->notes, $copy->paid, $copy->status]);

        // On a day of the month view: the time of the event.
        $page->call('pasteEvent', $event->id, '2026-12-04')->assertReturned(true);
        $this->assertTrue(Appointment::where('starts_at', CarbonImmutable::parse('2026-12-04 10:15', 'Europe/Rome')->utc())->exists());

        // The cells it needs are not free (another event of the same professional): it does not fit.
        $page->call('pasteEvent', $event->id, CarbonImmutable::parse('2026-12-03 08:30', 'Europe/Rome')->toIso8601String())
            ->assertReturned(false)->assertNotified('L’evento non ci sta');
        // Past the end of the day.
        $page->call('pasteEvent', $event->id, CarbonImmutable::parse('2026-12-05 20:30', 'Europe/Rome')->toIso8601String())
            ->assertReturned(false)->assertNotified('L’evento non ci sta');
        $this->assertSame(3, Appointment::count());

        // A cancelled event or one of another professional does not take the cells.
        $copy->update(['status' => AppointmentStatus::Cancelled->value]);
        $other = User::factory()->create();
        Appointment::factory()->create(['user_id' => $other->id, 'starts_at' => CarbonImmutable::parse('2026-12-03 09:00', 'Europe/Rome')->utc(), 'ends_at' => CarbonImmutable::parse('2026-12-03 10:00', 'Europe/Rome')->utc()]);
        $page->call('pasteEvent', $event->id, CarbonImmutable::parse('2026-12-03 09:00', 'Europe/Rome')->toIso8601String())->assertReturned(true);
    }

    #[Test]
    public function duplicatingAnEventCopiesItOnTheChosenDays(): void
    {
        $event = Appointment::factory()->create([
            'user_id' => $this->pro->id,
            'patient_id' => Patient::factory()->create()->id,
            'title' => 'Terapia manuale',
            'price' => '50.00',
            'paid' => true,
            'notes' => 'Nota riservata',
            'status' => AppointmentStatus::Completed->value,
            'starts_at' => CarbonImmutable::parse('2026-12-01 10:15', 'Europe/Rome')->utc(),
            'ends_at' => CarbonImmutable::parse('2026-12-01 10:45', 'Europe/Rome')->utc(),
        ]);

        $created = Livewire::test(Calendario::class)->instance()->duplicateEvent($event->id, false, [
            ['date' => '2026-12-22', 'start' => '10:15', 'end' => '10:45'],
            ['date' => '2026-12-24', 'start' => '16:00', 'end' => '16:30'],
            ['date' => '2026-12-25', 'start' => '11:00', 'end' => '10:00'], // end before start: skipped
            ['date' => '2026-02-30', 'start' => '10:00', 'end' => '11:00'], // no such day: skipped
            'rubbish',
        ]);

        $this->assertSame(2, $created);
        $copies = Appointment::whereKeyNot($event->id)->orderBy('starts_at')->get();
        $this->assertCount(2, $copies);
        $this->assertSame('2026-12-22 09:15:00', $copies[0]->starts_at->format('Y-m-d H:i:s')); // UTC
        $this->assertSame('2026-12-24 15:30:00', $copies[1]->ends_at->format('Y-m-d H:i:s'));
        foreach ($copies as $copy) {
            $this->assertSame('Terapia manuale', $copy->title);
            $this->assertSame($event->patient_id, $copy->patient_id);
            $this->assertSame('50.00', $copy->price);
            $this->assertFalse($copy->paid);
            $this->assertSame(AppointmentStatus::Scheduled, $copy->status);
            $this->assertNull($copy->notes);
        }

        Livewire::test(Calendario::class)->instance()->duplicateEvent($event->id, true, [['date' => '2026-12-29', 'start' => '09:00', 'end' => '09:30']]);
        $this->assertSame('Nota riservata', Appointment::latest('id')->first()->notes);
    }
}
