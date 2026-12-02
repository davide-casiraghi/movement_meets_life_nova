<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\Calendario;
use App\Filament\Pages\PrenotazioniOnline;
use App\Filament\Resources\Patients\PatientResource;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use App\Services\Gestionale\OnlineBooking;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PrenotazioniOnlineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));
        $this->travelTo(CarbonImmutable::parse('2026-12-02 09:00', 'Europe/Rome'));

        $pro = User::factory()->create();
        $pro->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($pro);
    }

    private function booking(string $firstName, string $email, string $startsAt): Appointment
    {
        $patient = Patient::factory()->create(['first_name' => $firstName, 'last_name' => 'Rossi', 'email' => $email]);

        return Appointment::create([
            'type' => 'work', 'status' => 'scheduled', 'patient_id' => $patient->id, 'source' => OnlineBooking::SOURCE,
            'title' => 'Sessione da 60 minuti', 'starts_at' => $startsAt, 'ends_at' => CarbonImmutable::parse($startsAt)->addHour(),
        ]);
    }

    #[Test]
    public function withoutBookingsItShowsTheEmptyState(): void
    {
        Livewire::test(PrenotazioniOnline::class)
            ->assertOk()
            ->assertSee('Prenotazione online')
            ->assertSee('Gestisci prenotazioni pazienti')
            ->assertSee('Nessuna prenotazione')
            ->assertSee('Le nuove prenotazioni online appariranno qui.');
    }

    #[Test]
    public function itListsOnlyTheOnlineBookingsAndSearchesByPatient(): void
    {
        $mario = $this->booking('Mario', 'mario@example.test', '2026-12-10 09:00:00');
        $anna = $this->booking('Anna', 'anna@example.test', '2026-11-20 09:00:00');
        $fromCalendar = Appointment::create([
            'type' => 'work', 'status' => 'scheduled', 'title' => 'Dal calendario',
            'starts_at' => '2026-12-11 09:00:00', 'ends_at' => '2026-12-11 10:00:00',
        ]);

        Livewire::test(PrenotazioniOnline::class)
            ->assertCanSeeTableRecords([$mario, $anna])
            ->assertCanNotSeeTableRecords([$fromCalendar])
            ->searchTable('anna@example')
            ->assertCanSeeTableRecords([$anna])
            ->assertCanNotSeeTableRecords([$mario])
            ->searchTable('')
            ->filterTable('when', 'upcoming')
            ->assertCanSeeTableRecords([$mario])
            ->assertCanNotSeeTableRecords([$anna]);
    }

    #[Test]
    public function theNameOpensThePatientAndTheDateOpensTheEventInTheCalendar(): void
    {
        $booking = $this->booking('Mario', 'mario@example.test', '2026-12-10 09:00:00');

        $table = Livewire::test(PrenotazioniOnline::class)->instance()->getTable();
        $this->assertSame(PatientResource::getUrl('view', ['record' => $booking->patient_id]), $table->getColumn('patient.last_name')->record($booking)->getUrl());
        $this->assertSame(Calendario::getUrl(['evento' => $booking->id]), $table->getColumn('starts_at')->record($booking)->getUrl());

        // The mobile opens WhatsApp; a landline is shown without a link.
        $booking->patient->update(['mobile' => '333 123 4567']);
        $this->assertSame('Telefono', $table->getColumn('phone')->getLabel());
        Livewire::test(PrenotazioniOnline::class)
            ->assertSeeHtml('333 123 4567 <a href="https://wa.me/393331234567" target="_blank"')
            ->assertSeeHtml('images/gestionale/whatsapp.png');
        $booking->patient->update(['mobile' => null, 'phone' => '011 1234567']);
        Livewire::test(PrenotazioniOnline::class)->assertSee('011 1234567')->assertDontSeeHtml('wa.me/');

        // The calendar opens on that day with "Modifica evento" open.
        Livewire::withQueryParams(['evento' => $booking->id])
            ->test(Calendario::class)
            ->assertSet('initialDate', '2026-12-10')
            ->call('mountDefaultActions') // wire:init in the browser
            ->assertSet('mountedActions.0.name', 'editEvent')
            ->assertSet('mountedActions.0.arguments', fn (array $arguments) => ($arguments['id'] ?? null) === $booking->id);

        Livewire::withQueryParams(['evento' => 999999])
            ->test(Calendario::class)
            ->assertSet('initialDate', null)
            ->call('mountDefaultActions')
            ->assertSet('mountedActions', []);
    }

    #[Test]
    public function aBookingFromTheSiteIsMarkedAsOnline(): void
    {
        Mail::fake();
        config(['gestionale.working_hours' => [1 => [], 2 => [], 3 => [], 4 => [['10:00', '17:00']], 5 => [], 6 => [], 7 => []]]);

        $appointment = app(OnlineBooking::class)->book([
            'first_name' => 'Mario', 'last_name' => 'Rossi', 'email' => 'mario@example.test', 'phone' => '333 1234567',
            'main_complaint' => 'Dolore lombare', 'main_intensity' => '4', 'date' => '2026-12-03', 'time' => '10:00',
        ]);

        $this->assertSame(OnlineBooking::SOURCE, $appointment->fresh()->source);
    }
}
