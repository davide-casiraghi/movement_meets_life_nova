<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\Calendario;
use App\Filament\Pages\GiornateRsa;
use App\Filament\Resources\RsaFacilities\Pages\ListRsaFacilities;
use App\Models\Invoice;
use App\Models\RsaDay;
use App\Models\RsaFacility;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Calendario › Giornate RSA. */
class GiornateRsaTest extends TestCase
{
    use RefreshDatabase;

    private RsaFacility $rsa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Carbon::setTestNow('2026-12-15 10:00:00');
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));

        $user = User::factory()->create();
        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($user);

        $this->rsa = $this->facility('RSA Villa Serena', 30);
    }

    #[Test]
    public function theCalendarHasTheButtonOfTheRegister(): void
    {
        Livewire::test(Calendario::class)
            ->assertSee('Giornate RSA')
            ->assertSeeHtml(GiornateRsa::getUrl());

        $this->actingAs(User::factory()->create());
        $this->assertFalse(GiornateRsa::canAccess());
        Livewire::test(Calendario::class)->assertDontSeeHtml(GiornateRsa::getUrl());
    }

    #[Test]
    public function aDayIsAddedWithItsHours(): void
    {
        Livewire::test(GiornateRsa::class)
            ->assertSee(['Giornate RSA', 'Non inserire nomi o dati dei pazienti.', 'Nessuna giornata'])
            ->mountAction('addDay')
            // One RSA: already chosen. Only "Ore" until the hours of a full day are set.
            // 1 hour of break by default.
            ->assertSchemaStateSet(['rsa_facility_id' => $this->rsa->id, 'duration' => 'hours', 'break_minutes' => 60])
            ->setActionData(['date' => '2026-12-03', 'starts_at' => '09:00', 'ends_at' => '13:30', 'break_minutes' => 0, 'note' => 'Riunione di équipe'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $day = RsaDay::sole();
        $this->assertSame(['2026-12-03', '09:00:00', '13:30:00', '4.50', 'hours'], [$day->date->format('Y-m-d'), $day->starts_at, $day->ends_at, $day->hours, $day->duration]);
        $this->assertSame(135.0, $day->amount());

        Livewire::test(GiornateRsa::class)
            ->assertCanSeeTableRecords([$day])
            ->assertSee(['Gio 03-12-2026', 'RSA Villa Serena', '09:00-13:30', '4,5', '135,00 €', 'No', 'Riunione di équipe', 'Totale ore']);
    }

    #[Test]
    public function theLunchBreakIsTakenOffTheHours(): void
    {
        $this->rsa->update(['default_break_minutes' => 60]);

        // The usual break of the RSA is proposed.
        Livewire::test(GiornateRsa::class)
            ->mountAction('addDay')
            // 9-18 proposed, every 15 minutes.
            ->assertSchemaStateSet(['break_minutes' => 60, 'starts_at' => '09:00', 'ends_at' => '18:00'])
            ->setActionData(['date' => '2026-12-03'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $day = RsaDay::sole();
        $this->assertSame(['8.00', 60, '09:00-18:00 (pausa 1 h)', 240.0], [$day->hours, $day->break_minutes, $day->timeLabel(), $day->amount()]);
        $this->assertSame('1 h 30 min', RsaDay::breakText(90));
        $this->assertSame('30 min', RsaDay::breakText(30));
        $this->assertSame(['06:00', '06:15', '06:30', '06:45', '07:00'], array_slice(array_keys(RsaDay::timeOptions()), 0, 5));
        $this->assertSame('22:00', array_key_last(RsaDay::timeOptions()));
        $this->assertSame([0 => 'Nessuna', 15 => '15 min', 30 => '30 min', 45 => '45 min', 60 => '1 h'], array_slice(RsaDay::breakOptions(), 0, 5, true));

        // Only quarters of an hour.
        Livewire::test(GiornateRsa::class)
            ->mountAction('addDay')
            ->setActionData(['starts_at' => '09:10', 'break_minutes' => 20])
            ->callMountedAction()
            ->assertHasActionErrors(['starts_at', 'break_minutes']);

        // A break longer than the hours is refused.
        Livewire::test(GiornateRsa::class)
            ->mountAction('addDay')
            ->setActionData(['starts_at' => '09:00', 'ends_at' => '10:00', 'break_minutes' => 60])
            ->callMountedAction()
            ->assertHasActionErrors(['break_minutes']);

        // A full day has its own hours: no break.
        $this->rsa->update(['full_day_hours' => 8]);
        Livewire::test(GiornateRsa::class)
            ->mountAction('addDay')
            ->setActionData(['date' => '2026-12-04', 'duration' => 'full_day', 'starts_at' => null, 'ends_at' => null, 'break_minutes' => 60])
            ->callMountedAction()
            ->assertHasNoActionErrors();
        $this->assertSame(['8.00', 0], [RsaDay::latest('id')->first()->hours, RsaDay::latest('id')->first()->break_minutes]);
    }

    #[Test]
    public function theTimesAreRequiredForHoursAndTheEndAfterTheStart(): void
    {
        Livewire::test(GiornateRsa::class)
            ->mountAction('addDay')
            ->setActionData(['starts_at' => null, 'ends_at' => null])
            ->callMountedAction()
            ->assertHasActionErrors(['starts_at' => 'required', 'ends_at' => 'required'])
            ->setActionData(['starts_at' => '14:00', 'ends_at' => '10:00'])
            ->callMountedAction()
            ->assertHasActionErrors(['ends_at']);

        $this->assertSame(0, RsaDay::count());
    }

    #[Test]
    public function aFullOrHalfDayTakesTheHoursOfTheRsa(): void
    {
        $this->assertSame(['hours' => 'Ore'], $this->rsa->durations());
        $this->rsa->update(['full_day_hours' => 8, 'half_day_hours' => 4]);
        $this->assertSame(['hours' => 'Ore', 'full_day' => 'Giornata intera', 'half_day' => 'Mezza giornata'], $this->rsa->durations());

        Livewire::test(GiornateRsa::class)
            ->mountAction('addDay')
            ->setActionData(['duration' => 'half_day', 'starts_at' => null, 'ends_at' => null])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $day = RsaDay::sole();
        $this->assertSame(['half_day', '4.00', null], [$day->duration, $day->hours, $day->starts_at]);
        $this->assertSame('Mezza giornata', $day->timeLabel());
    }

    #[Test]
    public function theRegisterIsFilteredByMonthRsaAndBilled(): void
    {
        $other = $this->facility('RSA Il Faro', 25);
        $december = $this->day($this->rsa, '2026-12-02', 4);
        $november = $this->day($this->rsa, '2026-11-20', 3);
        $faro = $this->day($other, '2026-12-05', 2);
        $billed = $this->day($this->rsa, '2026-12-09', 5, invoiced: true);

        // The current month first.
        Livewire::test(GiornateRsa::class)
            ->assertCanSeeTableRecords([$december, $faro, $billed])
            ->assertCanNotSeeTableRecords([$november])
            ->assertSee(['11', '320,00 €']) // 4+2+5 hours; 120+50+150 €
            ->filterTable('month', ['value' => '2026-11'])
            ->assertCanSeeTableRecords([$november])
            ->assertCanNotSeeTableRecords([$december])
            ->filterTable('month', ['value' => null])
            ->filterTable('rsa_facility_id', $other->id)
            ->assertCanSeeTableRecords([$faro])
            ->assertCanNotSeeTableRecords([$december, $november])
            ->removeTableFilter('rsa_facility_id')
            ->filterTable('invoiced', false)
            ->assertCanSeeTableRecords([$december, $november, $faro])
            ->assertCanNotSeeTableRecords([$billed]);
    }

    #[Test]
    public function aBilledDayCannotBeChangedAndReturnsToBillWhenItsInvoiceIsDeleted(): void
    {
        $day = $this->day($this->rsa, '2026-12-09', 5, invoiced: true);

        Livewire::test(GiornateRsa::class)
            ->assertSee('Sì · 1/2026')
            ->assertTableActionHidden('edit', $day)
            ->assertTableActionHidden('delete', $day);
        $this->assertFalse(auth()->user()->can('update', $day));
        $this->assertFalse(auth()->user()->can('delete', $day));

        $day->invoice->delete();
        $this->assertFalse($day->fresh()->isInvoiced());
        $this->assertTrue(auth()->user()->can('delete', $day->fresh()));
    }

    #[Test]
    public function anRsaWithDaysIsNotDeleted(): void
    {
        $empty = $this->facility('RSA Vuota', 20);
        $this->day($this->rsa, '2026-12-02', 4);

        Livewire::test(ListRsaFacilities::class)
            ->assertTableActionDisabled('delete', $this->rsa)
            ->assertTableActionEnabled('delete', $empty);
    }

    #[Test]
    public function theDaysAreReadOnlyBlocksOfTheCalendar(): void
    {
        $this->day($this->rsa, '2026-12-02', 4.5, start: '09:00', end: '13:30');
        $this->rsa->update(['full_day_hours' => 8]);
        RsaDay::create(['rsa_facility_id' => $this->rsa->id, 'date' => '2026-12-03', 'duration' => 'full_day', 'hours' => 8]);
        $this->day($this->rsa, '2026-12-20', 2); // another week

        $events = collect(Livewire::test(Calendario::class)->instance()->getEvents('2026-11-30T00:00:00+01:00', '2026-12-07T00:00:00+01:00'))
            ->filter(fn ($event) => str_starts_with($event['id'], 'rsa-'))->values();

        $this->assertCount(2, $events);
        $this->assertSame(['RSA Villa Serena', '2026-12-02T09:00', '2026-12-02T13:30', false, false], [$events[0]['title'], $events[0]['start'], $events[0]['end'], $events[0]['allDay'], $events[0]['editable']]);
        $this->assertSame(['2026-12-03', true, 'Giornata intera', '8 ore'], [$events[1]['start'], $events[1]['allDay'], $events[1]['extendedProps']['tooltip']['time'], $events[1]['extendedProps']['tooltip']['title']]);
        $this->assertTrue($events[0]['extendedProps']['readOnly']);
        $this->assertSame(GiornateRsa::getUrl(), $events[0]['extendedProps']['url']);

        // Not for who does not see the accounting.
        $this->actingAs(User::factory()->create());
        $this->assertSame([], Calendario::rsaEvents('2026-11-30T00:00:00+01:00', '2026-12-07T00:00:00+01:00'));
    }

    private function facility(string $name, float $rate): RsaFacility
    {
        return RsaFacility::create(['name' => $name, 'address' => 'Via Roma 1', 'postal_code' => '20900', 'city' => 'Monza', 'province' => 'MB', 'recipient_code' => 'ABC1234', 'hourly_rate' => $rate]);
    }

    private function day(RsaFacility $rsa, string $date, float $hours, bool $invoiced = false, ?string $start = null, ?string $end = null): RsaDay
    {
        $invoice = $invoiced ? Invoice::create(['type' => 'electronic', 'year' => 2026, 'number' => 1, 'issued_on' => '2026-12-10', 'payment_method' => 'bank_transfer', 'tax_regime' => 'RF19', 'customer' => ['name' => $rsa->name]]) : null;

        return RsaDay::create(['rsa_facility_id' => $rsa->id, 'date' => $date, 'starts_at' => $start, 'ends_at' => $end, 'hours' => $hours, 'invoice_id' => $invoice?->id]);
    }
}
