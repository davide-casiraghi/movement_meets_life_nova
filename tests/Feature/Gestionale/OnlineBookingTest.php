<?php

namespace Tests\Feature\Gestionale;

use App\Enums\ContactPreference;
use App\Http\Controllers\BookATreatmentController;
use App\Http\Livewire\BookTreatment;
use App\Mail\OnlineBookingConfirmationMail;
use App\Mail\OnlineBookingMail;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\PatientEvaluation;
use App\Models\Service;
use App\Models\User;
use App\Services\Gestionale\OnlineBooking;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OnlineBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        // Wednesday 2 December 2026, 09:00 Rome: the first bookable day is Thursday 3.
        $this->travelTo(CarbonImmutable::parse('2026-12-02 09:00', 'Europe/Rome'));

        config([
            'gestionale.timezone' => 'Europe/Rome',
            'gestionale.working_hours' => [
                1 => [], 2 => [], 3 => [['10:00', '17:00']], 4 => [['10:00', '17:00']], 5 => [], 6 => [], 7 => [],
            ],
            'gestionale.online_booking.notify_email' => 'studio@example.test',
            'honeypot.enabled' => false,
        ]);

        $this->pro = User::factory()->create();
        $this->pro->assignRole(User::PHYSIOTHERAPIST_ROLE);
    }

    private function details(array $overrides = []): array
    {
        return $overrides + [
            'first_name' => 'Mario',
            'last_name' => 'Rossi',
            'email' => 'Mario.Rossi@example.test',
            'phone' => '333 1234567',
            'main_complaint' => 'Dolore lombare a destra',
            'main_intensity' => '4',
            'secondary_complaint' => 'Rigidità cervicale',
            'secondary_intensity' => '2',
            'question' => 'Devo portare gli esami?',
            'contact_preference' => ContactPreference::WhatsApp->value,
            'consent' => true,
        ];
    }

    private function bookThursdayAt(string $time, array $overrides = [])
    {
        $component = Livewire::test(BookTreatment::class)
            ->call('selectDate', '2026-12-03')
            ->call('selectTime', $time)
            ->call('next')
            ->assertSet('step', 'details');

        foreach ($this->details($overrides) as $field => $value) {
            $component->set($field, $value);
        }

        return $component->call('submit');
    }

    #[Test]
    public function thePageIsLinkedFromTheFooter(): void
    {
        app()->setLocale('it');
        $html = view('forms.bookATreatmentNew')->render();

        $this->assertStringContainsString('Seleziona data e ora', $html);
        // The footer links "Prenota un trattamento" (this page); the old page is hidden.
        $this->assertStringContainsString('href="'.route('bookATreatment.create').'"', $html);
        $this->assertStringContainsString('prenota-un-trattamento"', route('bookATreatment.create').'"');
        $this->assertStringNotContainsString('Prenota un trattamento - old', $html);
        $this->assertStringNotContainsString('prenota-un-trattamento-old', $html);
        $this->assertStringNotContainsString(' - New', $html);
    }

    #[Test]
    public function theOldAddressesOfTheBookingPageRedirectToIt(): void
    {
        app()->setLocale('it');
        $controller = app(BookATreatmentController::class);
        $this->assertSame('forms.bookATreatmentNew', $controller->create(request())->name());
        $this->get('/it/prenota-un-trattamento-old')->assertRedirect('/it/prenota-un-trattamento')->assertStatus(301);
        $this->get('/en/book-a-treatment-old')->assertRedirect('/en/book-a-treatment')->assertStatus(301);
        $this->get('/it/prenota-un-trattamento-new')->assertRedirect('/it/prenota-un-trattamento')->assertStatus(301);
        $this->get('/en/book-a-treatment-new')->assertRedirect('/en/book-a-treatment')->assertStatus(301);
    }

    #[Test]
    public function theEnglishSiteIsTranslated(): void
    {
        app()->setLocale('en');

        $html = view('forms.bookATreatmentNew')->render();
        $this->assertStringContainsString('Select a date and time', $html);
        $this->assertStringContainsString('December 2026', $html);
        $this->assertStringContainsString('60-minute session', $html);
        $this->assertStringContainsString('Get a treatment', $html);
        $this->assertStringNotContainsString('Get a treatment - old', $html);
        $this->assertStringNotContainsString('Seleziona data e ora', $html);

        Livewire::test(BookTreatment::class)
            ->call('selectDate', '2026-12-03')
            ->assertSee('Thursday, December 3')
            ->call('selectTime', '10:00')
            ->assertSee('Next')
            ->call('next')
            ->assertSee('Enter your details')
            ->assertSee('Any of these options is fine for me')
            ->assertSee('Cancellations: let me know at least 24 hours in advance. With shorter notice, half of the session will be charged.')
            ->call('submit')
            ->assertSee('This field is required.')
            ->assertSee('To book, your consent to the processing of health data is required.');
    }

    #[Test]
    public function onlyWholeFreeHoursAfterTheNoticeAreOffered(): void
    {
        Appointment::create([
            'type' => 'work', 'status' => 'scheduled', 'user_id' => $this->pro->id, 'title' => 'Occupato',
            'starts_at' => CarbonImmutable::parse('2026-12-03 12:30', 'Europe/Rome')->utc(),
            'ends_at' => CarbonImmutable::parse('2026-12-03 13:30', 'Europe/Rome')->utc(),
        ]);

        $booking = app(OnlineBooking::class);

        // Today is within the 24 hours of notice.
        $this->assertSame([], $booking->slotsOn('2026-12-02'));
        // 10, 11, then 13:30 is not a whole hour: 14, 15, 16.
        $this->assertSame(['10:00', '11:00', '14:00', '15:00', '16:00'], $booking->slotsOn('2026-12-03'));

        Livewire::test(BookTreatment::class)
            ->call('selectDate', '2026-12-05') // Saturday: no hours
            ->assertSet('date', null)
            ->call('selectDate', '2026-12-03')
            ->call('selectTime', '12:00') // taken
            ->assertSet('time', null)
            ->call('next')
            ->assertSet('step', 'calendar');
    }

    #[Test]
    public function aBookingCreatesPatientAppointmentSelfAssessmentAndNotifies(): void
    {
        Mail::fake();

        $this->bookThursdayAt('11:00')->assertHasNoErrors()->assertSet('step', 'done');

        $patient = Patient::sole();
        $this->assertSame('mario.rossi@example.test', $patient->email);
        $this->assertSame('+39 333 1234567', $patient->mobile);
        $this->assertSame(ContactPreference::WhatsApp, $patient->contact_preference);

        $appointment = Appointment::sole();
        $this->assertSame($patient->id, $appointment->patient_id);
        $this->assertSame($this->pro->id, $appointment->user_id);
        $this->assertSame('2026-12-03 11:00', $appointment->starts_at->setTimezone('Europe/Rome')->format('Y-m-d H:i'));
        $this->assertSame('2026-12-03 12:00', $appointment->ends_at->setTimezone('Europe/Rome')->format('Y-m-d H:i'));
        $this->assertStringContainsString('Devo portare gli esami?', $appointment->notes);

        $evaluation = PatientEvaluation::sole();
        $this->assertSame(OnlineBooking::EVALUATION_TITLE, $evaluation->title);
        $this->assertStringContainsString('Dolore lombare a destra', $evaluation->content);
        $this->assertStringContainsString('4/5', $evaluation->content);
        $this->assertStringContainsString('Rigidità cervicale', $evaluation->content);
        $this->assertStringContainsString('2/5', $evaluation->content);

        // The slot is no longer free.
        $this->assertNotContains('11:00', app(OnlineBooking::class)->slotsOn('2026-12-03'));

        Mail::assertSent(OnlineBookingMail::class, function (OnlineBookingMail $mail) {
            $html = $mail->render();

            return $mail->hasTo('studio@example.test')
                && str_contains($html, 'Rossi Mario')
                && str_contains($html, 'Whatsapp')
                && ! str_contains($html, 'Dolore lombare'); // no health data in the email
        });
    }

    /** The practice of the confirmation emails. */
    private function studio(): void
    {
        config(['gestionale.studio' => [
            'practitioner' => 'Bianchi Anna', 'name' => '', 'street' => 'via Prova 1', 'postal_code' => '10100', 'city' => 'Torino',
            'province' => 'TO', 'register_number' => '', 'title' => '', 'vat_number' => '', 'phone' => '+39 011 000000', 'email' => 'risposte@example.test',
        ]]);
    }

    #[Test]
    public function thePatientGetsAConfirmationInItalian(): void
    {
        Mail::fake();
        $this->studio();
        app()->setLocale('it');

        $this->bookThursdayAt('11:00')->assertSet('step', 'done');

        Mail::assertSent(OnlineBookingConfirmationMail::class, 1);
        $mail = Mail::sent(OnlineBookingConfirmationMail::class)->sole();
        $this->assertSame('it', $mail->locale);
        $mail->assertTo('mario.rossi@example.test')
            ->assertHasReplyTo('risposte@example.test')
            ->assertHasSubject('Prenotazione registrata: giovedì 3 dicembre alle 11:00')
            ->assertSeeInText('Ciao Mario,')
            ->assertSeeInText('giovedì 3 dicembre 2026, 11:00 - 12:00')
            ->assertSeeInText('corso Vercelli 4, Torino')
            ->assertSeeInText('avvisami con almeno 24 ore di anticipo: altrimenti verrà addebitata metà della seduta.')
            ->assertSeeInText('risposte@example.test')
            ->assertSeeInText('+39 011 000000')
            ->assertSeeInText('Bianchi Anna');
        $this->assertNoHealthData($mail);
        // The practice still gets its own.
        Mail::assertSent(OnlineBookingMail::class, fn (OnlineBookingMail $mail) => $mail->hasTo('studio@example.test'));
    }

    #[Test]
    public function thePatientGetsAConfirmationInEnglish(): void
    {
        Mail::fake();
        $this->studio();
        app()->setLocale('en');

        $this->bookThursdayAt('11:00')->assertSet('step', 'done');

        $mail = Mail::sent(OnlineBookingConfirmationMail::class)->sole();
        $this->assertSame('en', $mail->locale);
        $mail->assertTo('mario.rossi@example.test')
            ->assertHasSubject('Booking confirmed: Thursday, December 3 at 11:00')
            ->assertSeeInText('Hi Mario,')
            ->assertSeeInText('Thursday, December 3, 2026, 11:00 - 12:00')
            ->assertSeeInText('corso Vercelli 4, Torino')
            ->assertSeeInText('at least 24 hours in advance: otherwise half of the session will be charged.')
            ->assertSeeInText('risposte@example.test')
            ->assertSeeInText('+39 011 000000')
            ->assertDontSeeInText('Ciao')
            ->assertDontSeeInText('appuntamento');
        $this->assertNoHealthData($mail);
    }

    #[Test]
    public function withoutAnAddressForTheVisitsTheConfirmationHasTheOneOfThePractice(): void
    {
        Mail::fake();
        $this->studio();
        config(['gestionale.visit_address' => '']);

        $this->bookThursdayAt('11:00')->assertSet('step', 'done');

        Mail::sent(OnlineBookingConfirmationMail::class)->sole()->assertSeeInText('via Prova 1, Torino (TO), 10100');
    }

    /** Neither the self-assessment, nor the question, nor the treatment. */
    private function assertNoHealthData(OnlineBookingConfirmationMail $mail): void
    {
        foreach (['Dolore lombare', 'Rigidità cervicale', 'portare gli esami', '4/5', (string) Appointment::sole()->title] as $text) {
            $mail->assertDontSeeInHtml($text)->assertDontSeeInText($text);
        }
    }

    #[Test]
    public function theConfirmationDoesNotCarryLinksTypedAsAName(): void
    {
        Mail::fake();

        $this->bookThursdayAt('11:00', ['first_name' => 'Vinci su www.spam.test'])->assertSet('step', 'done');

        Mail::sent(OnlineBookingConfirmationMail::class)->sole()->assertDontSeeInHtml('spam.test')->assertDontSeeInText('spam.test');
    }

    #[Test]
    public function aBookingIsKeptWhenTheEmailsCannotBeSent(): void
    {
        Mail::shouldReceive('to')->twice()->andThrow(new \RuntimeException('SMTP down'));

        $this->bookThursdayAt('11:00')->assertHasNoErrors()->assertSet('step', 'done');

        $this->assertSame(1, Appointment::count());
    }

    #[Test]
    public function anExistingPatientIsReusedOnlyWithSameNameAndEmail(): void
    {
        Mail::fake();
        $existing = Patient::create(['first_name' => 'Mario', 'last_name' => 'Rossi', 'email' => 'mario.rossi@example.test', 'mobile' => '+39 111']);

        $this->bookThursdayAt('10:00')->assertSet('step', 'done');
        $this->assertSame(1, Patient::count());
        $this->assertSame('+39 111', $existing->fresh()->mobile); // never overwritten
        $this->assertSame(ContactPreference::WhatsApp, $existing->fresh()->contact_preference);

        $this->bookThursdayAt('14:00', ['first_name' => 'Maria'])->assertSet('step', 'done');
        $this->assertSame(2, Patient::count());
    }

    #[Test]
    public function theFormShowsTheDurationOfTheChosenService(): void
    {
        $home = Service::create(['name' => 'Seduta a domicilio', 'duration_minutes' => 50, 'price' => 60, 'vat_code' => 'N2.2', 'booking_visible' => true]);

        $this->bookThursdayAt('10:00')->assertSee('Sessione da 60 minuti');

        $component = Livewire::test(BookTreatment::class)
            ->assertSee('Sessione da 60 minuti')
            ->call('selectDate', '2026-12-03')
            ->call('selectTime', '11:00')
            ->call('next')
            ->assertSee('11:00 - 12:00')
            ->assertSee('Seduta a domicilio - 50 min - 60,00 €')
            ->set('service_id', (string) $home->id)
            ->assertSee('Sessione da 50 minuti')
            ->assertSee('11:00 - 11:50')
            ->assertDontSee('11:00 - 12:00');

        foreach ($this->details() as $field => $value) {
            $component->set($field, $value);
        }
        $component->call('submit')->assertHasNoErrors()->assertSet('step', 'done')->assertSee('11:00 - 11:50');

        $this->assertEquals(50, Appointment::where('service_id', $home->id)->sole()->starts_at->diffInMinutes(Appointment::where('service_id', $home->id)->sole()->ends_at));

        // An unknown service falls back to the default session.
        Livewire::test(BookTreatment::class)->set('service_id', '999999')->assertSee('Sessione da 60 minuti');
    }

    #[Test]
    public function requiredFieldsAndConsentAreChecked(): void
    {
        $this->bookThursdayAt('10:00', ['first_name' => '', 'email' => 'nope', 'consent' => false])
            ->assertHasErrors(['first_name', 'email', 'consent'])
            ->assertSet('step', 'details');

        $this->assertSame(0, Appointment::count());
    }

    #[Test]
    public function aSlotTakenInTheMeantimeIsRefused(): void
    {
        $component = Livewire::test(BookTreatment::class)
            ->call('selectDate', '2026-12-03')
            ->call('selectTime', '15:00')
            ->call('next');

        Appointment::create([
            'type' => 'work', 'status' => 'scheduled', 'user_id' => $this->pro->id, 'title' => 'Occupato',
            'starts_at' => CarbonImmutable::parse('2026-12-03 15:00', 'Europe/Rome')->utc(),
            'ends_at' => CarbonImmutable::parse('2026-12-03 16:00', 'Europe/Rome')->utc(),
        ]);

        foreach ($this->details() as $field => $value) {
            $component->set($field, $value);
        }

        $component->call('submit')->assertHasErrors('time')->assertSet('step', 'calendar');
        $this->assertSame(1, Appointment::count());
    }
}
