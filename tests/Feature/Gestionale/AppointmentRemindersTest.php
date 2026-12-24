<?php

namespace Tests\Feature\Gestionale;

use App\Enums\AppointmentStatus;
use App\Console\Commands\SendAppointmentReminders;
use App\Enums\AppointmentType;
use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Mail\AppointmentReminderMail;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\ConsentType;
use App\Models\Patient;
use App\Models\PatientConsent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** "Attiva reminder automatici" (patient page, Appuntamenti) and gestionale:send-appointment-reminders. */
class AppointmentRemindersTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));
        $this->user = User::factory()->create();
        $this->user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($this->user);
        // Thursday 10 December 2026, 10:00 in Rome.
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00', 'Europe/Rome'));
    }

    private function appointment(Patient $patient, string $at, array $attributes = []): Appointment
    {
        $start = CarbonImmutable::parse($at, 'Europe/Rome')->utc();

        return Appointment::factory()->create($attributes + [
            'patient_id' => $patient->id, 'user_id' => $this->user->id, 'type' => AppointmentType::Work->value,
            'status' => AppointmentStatus::Scheduled->value, 'title' => 'Terapia manuale',
            'starts_at' => $start, 'ends_at' => $start->addMinutes(45),
        ]);
    }

    /** A patient who gave the consent "Promemoria appuntamenti" (which turns the option on). */
    private function consenting(array $attributes): Patient
    {
        $patient = Patient::factory()->create($attributes);
        PatientConsent::create(['patient_id' => $patient->id, 'consent_type_id' => ConsentType::where('key', ConsentType::APPOINTMENT_REMINDERS)->value('id'), 'granted_at' => now()]);

        return $patient->fresh();
    }

    #[Test]
    public function theConsentTurnsTheRemindersOnAndOff(): void
    {
        $type = ConsentType::where('key', ConsentType::APPOINTMENT_REMINDERS)->firstOrFail();
        $this->assertTrue($type->is_active);
        $this->assertFalse($type->is_required);

        // Given when signing: on.
        $patient = Patient::factory()->create(['email' => 'mario@example.test', 'auto_reminders' => false]);
        $consent = PatientConsent::create(['patient_id' => $patient->id, 'consent_type_id' => $type->id, 'granted_at' => now()]);
        $this->assertTrue($patient->fresh()->auto_reminders);
        $this->assertTrue($patient->fresh()->hasConsent(ConsentType::APPOINTMENT_REMINDERS));

        // Revoked: off, and it cannot be turned on again.
        $consent->update(['revoked_at' => now()]);
        $this->assertFalse($patient->fresh()->auto_reminders);
        Livewire::withQueryParams(['tab' => 'appuntamenti'])->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->call('setAutoReminders', true)
            ->assertNotified('Manca il consenso «Promemoria appuntamenti»');
        $this->assertFalse($patient->fresh()->auto_reminders);

        // Without an email the consent alone does not turn them on.
        $noEmail = Patient::factory()->create(['email' => null]);
        PatientConsent::create(['patient_id' => $noEmail->id, 'consent_type_id' => $type->id, 'granted_at' => now()]);
        $this->assertFalse($noEmail->fresh()->auto_reminders);
    }

    #[Test]
    public function theOptionIsSetForThePatientInTheAppointmentsTab(): void
    {
        $patient = $this->consenting(['email' => 'mario@example.test']);
        $patient->update(['auto_reminders' => false]);
        $page = Livewire::withQueryParams(['tab' => 'appuntamenti'])->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->assertSee('Attiva reminder automatici')
            ->call('setAutoReminders', true)
            ->assertNotified('Reminder automatici attivati');
        $this->assertTrue($patient->fresh()->auto_reminders);

        $page->call('setAutoReminders', false)->assertNotified('Reminder automatici disattivati');
        $this->assertFalse($patient->fresh()->auto_reminders);

        // Without an email it cannot be turned on.
        $patient->update(['email' => null]);
        Livewire::withQueryParams(['tab' => 'appuntamenti'])->test(ViewPatient::class, ['record' => $patient->getRouteKey()])
            ->call('setAutoReminders', true)
            ->assertNotified('Il paziente non ha un indirizzo email');
        $this->assertFalse($patient->fresh()->auto_reminders);
    }

    #[Test]
    public function theSendingTimeDependsOnTheAppointment(): void
    {
        $send = fn (string $start) => SendAppointmentReminders::sendAt(CarbonImmutable::parse($start, 'Europe/Rome'))->format('D Y-m-d H:i');

        // Two days before at 18: time to cancel 24 hours before.
        $this->assertSame('Wed 2026-12-09 18:00', $send('2026-12-11 15:00'));
        $this->assertSame('Wed 2026-12-09 18:00', $send('2026-12-11 08:00'));
        $this->assertSame('Thu 2026-12-10 18:00', $send('2026-12-12 09:00'));   // Saturday
        $this->assertSame('Fri 2026-12-11 18:00', $send('2026-12-13 10:00'));   // Sunday
        $this->assertSame('Mon 2026-12-14 18:00', $send('2026-12-16 09:00'));   // Wednesday
        // Monday and Tuesday: Saturday morning, no messages on Sunday.
        $this->assertSame('Sat 2026-12-12 10:00', $send('2026-12-14 09:00'));
        $this->assertSame('Sat 2026-12-12 10:00', $send('2026-12-14 17:00'));
        $this->assertSame('Sat 2026-12-12 10:00', $send('2026-12-15 08:00'));
        $this->assertSame('Sat 2026-12-12 10:00', $send('2026-12-15 19:00'));

        $good = fn (string $now) => SendAppointmentReminders::goodTime(CarbonImmutable::parse($now, 'Europe/Rome'));
        $this->assertTrue($good('2026-12-10 08:00'));
        $this->assertFalse($good('2026-12-10 13:30'));   // lunch
        $this->assertFalse($good('2026-12-10 20:00'));   // late evening
        $this->assertFalse($good('2026-12-10 07:45'));
    }

    #[Test]
    public function theReminderGoesOutAtItsTimeOnce(): void
    {
        Mail::fake();
        $mario = $this->consenting(['first_name' => 'Mario', 'email' => 'mario@example.test']);
        $saturday = $this->appointment($mario, '2026-12-12 09:30');                     // Saturday: Thursday at 18
        $monday = $this->appointment($mario, '2026-12-14 15:00');                       // Monday: Saturday at 10
        $tuesday = $this->appointment($mario, '2026-12-15 09:00');                      // Tuesday: Saturday at 10
        $cancelled = $this->appointment($mario, '2026-12-12 09:00', ['status' => AppointmentStatus::Cancelled->value]);
        $holiday = $this->appointment($mario, '2026-12-12 08:00', ['type' => AppointmentType::Holiday->value]);
        $anna = Patient::factory()->create(['email' => 'anna@example.test', 'auto_reminders' => false]);
        $this->appointment($anna, '2026-12-12 09:30');                                  // option off
        $luca = Patient::factory()->create(['email' => 'luca@example.test', 'auto_reminders' => true]);
        $this->appointment($luca, '2026-12-12 09:30');                                  // option on but no consent

        // Thursday 10:00: nothing is due yet.
        $this->artisan('gestionale:send-appointment-reminders')->assertSuccessful();
        Mail::assertNothingSent();

        // Thursday 18:00: Saturday's, with date and time in the subject; the answer to the studio.
        $this->travelTo(CarbonImmutable::parse('2026-12-10 18:00', 'Europe/Rome'));
        $this->artisan('gestionale:send-appointment-reminders');
        Mail::assertSent(AppointmentReminderMail::class, 1);
        Mail::assertSent(AppointmentReminderMail::class, fn (AppointmentReminderMail $mail) => $mail->hasTo('mario@example.test')
            && $mail->when === 'sabato 12 dicembre, alle 09:30'
            && $mail->envelope()->subject === 'Promemoria appuntamento: sabato 12 dicembre alle 09:30'
            && $mail->address === \App\Services\Gestionale\FormDocuments::studioAddress());
        $this->assertNotNull($saturday->fresh()->reminder_sent_at);
        $this->assertTrue(AccessLog::where('event', 'appointment_reminder_sent')->where('subject_id', $mario->id)->exists());
        $this->assertNull($monday->fresh()->reminder_sent_at);

        // Friday 18:00: not twice.
        $this->travelTo(CarbonImmutable::parse('2026-12-11 18:00', 'Europe/Rome'));
        $this->artisan('gestionale:send-appointment-reminders');
        Mail::assertSent(AppointmentReminderMail::class, 1);

        // Saturday 10:00: Monday's and Tuesday's.
        $this->travelTo(CarbonImmutable::parse('2026-12-12 10:00', 'Europe/Rome'));
        $this->artisan('gestionale:send-appointment-reminders');
        Mail::assertSent(AppointmentReminderMail::class, 3);
        $this->assertNotNull($tuesday->fresh()->reminder_sent_at);
        foreach ([$cancelled, $holiday] as $appointment) {
            $this->assertNull($appointment->fresh()->reminder_sent_at);
        }

        // Moved to Wednesday: it goes out again, two days before at 18.
        $start = CarbonImmutable::parse('2026-12-16 11:00', 'Europe/Rome')->utc();
        $monday->update(['starts_at' => $start, 'ends_at' => $start->addMinutes(45)]);
        $this->assertNull($monday->fresh()->reminder_sent_at);
        $this->travelTo(CarbonImmutable::parse('2026-12-14 18:00', 'Europe/Rome'));
        $this->artisan('gestionale:send-appointment-reminders');
        Mail::assertSent(AppointmentReminderMail::class, 4);

        // A home visit: its address. Never the title (what the therapy is for).
        $home = $this->appointment($mario, '2026-12-16 15:00', ['address' => 'Via Verdi 45, Milano']);
        $this->assertSame('Via Verdi 45, Milano', SendAppointmentReminders::address($home));
        $html = (new AppointmentReminderMail('Mario', 'Studio Rossi', 'domani, venerdì 11 dicembre, alle 09:30', 'Via Verdi 45, Milano', CarbonImmutable::parse('2026-12-11 09:30')))->render();
        $this->assertStringContainsString('le ricordiamo il suo appuntamento di domani, venerdì 11 dicembre, alle 09:30, in Via Verdi 45, Milano.', $html);
        $this->assertStringNotContainsString('Terapia manuale', $html);
        $this->assertStringContainsString('Se non può venire, risponda a questa email', $html);
        $this->assertStringContainsString('Le disdette con meno di 24 ore di preavviso comportano l’addebito di metà della seduta.', $html);
    }

    #[Test]
    public function oneBookedLateGoesOutAtAGoodTime(): void
    {
        Mail::fake();
        $mario = $this->consenting(['email' => 'mario@example.test']);

        // Booked on Thursday at 21:00 for Friday at 11: its time (Wednesday 18) has passed, not in the evening…
        $this->travelTo(CarbonImmutable::parse('2026-12-10 21:00', 'Europe/Rome'));
        $appointment = $this->appointment($mario, '2026-12-11 11:00');
        $this->artisan('gestionale:send-appointment-reminders');
        Mail::assertNothingSent();

        // …but on Friday at 8.
        $this->travelTo(CarbonImmutable::parse('2026-12-11 08:00', 'Europe/Rome'));
        $this->artisan('gestionale:send-appointment-reminders');
        Mail::assertSent(AppointmentReminderMail::class, 1);
        $this->assertSame('oggi, venerdì 11 dicembre, alle 11:00', Mail::sent(AppointmentReminderMail::class)->first()->when);

        // Within 2 hours of the appointment: none.
        $this->appointment($mario, '2026-12-11 09:30');
        $this->artisan('gestionale:send-appointment-reminders');
        Mail::assertSent(AppointmentReminderMail::class, 1);
    }

    #[Test]
    public function theGdprFormShowsTheChoiceInItsBoxes(): void
    {
        $patient = Patient::factory()->create();
        $html = fn (array $choices) => \App\Services\Gestionale\FormDocuments::filled(['lib:gdpr'], $patient, null, $choices)[0]['html'];
        // Before signing (signing page): no boxes, the choice is made with the buttons below.
        $this->assertStringNotContainsString('&#9744;', $html([]));
        $this->assertStringNotContainsString('{{consenso', $html([]));
        // A generated form (to fill in with a pen): both empty.
        $blank = \App\Services\Gestionale\FormDocuments::fill('{{consenso.appointment_reminders}}', \App\Services\Gestionale\FormDocuments::values(blank: true));
        $this->assertStringContainsString('&#9744;</span> SI &nbsp; <span style="font-family: \'DejaVu Sans\', sans-serif; font-size: 1.25em;">&#9744;</span> NO', $blank);
        // Signed: the choice crossed.
        $this->assertStringContainsString('&#9746;</span> SI', $html([ConsentType::APPOINTMENT_REMINDERS => true]));
        $no = $html([ConsentType::APPOINTMENT_REMINDERS => false]);
        $this->assertStringContainsString('&#9744;</span> SI', $no);
        $this->assertStringContainsString('&#9746;</span> NO', $no);
    }

    #[Test]
    public function theChannelCanBeWhatsappOnceTheApiIsSet(): void
    {
        $patient = $this->consenting(['first_name' => 'Mario', 'email' => 'mario@example.test', 'mobile' => '333 123 4567']);
        $page = fn () => Livewire::withQueryParams(['tab' => 'appuntamenti'])->test(ViewPatient::class, ['record' => $patient->getRouteKey()]);

        // Without the API: WhatsApp cannot be chosen.
        config(['services.whatsapp_cloud.token' => null]);
        $page()->assertSee('WhatsApp (da attivare)')
            ->call('setReminderChannel', 'whatsapp')->assertNotified('WhatsApp non è ancora attivo');
        $this->assertSame('email', $patient->fresh()->reminder_channel);

        config(['services.whatsapp_cloud' => ['token' => 'test-token', 'phone_number_id' => '123456', 'reminder_template' => 'promemoria_appuntamento', 'language' => 'it', 'version' => 'v21.0']]);
        $page()->assertDontSee('WhatsApp (da attivare)')
            ->call('setReminderChannel', 'whatsapp')->assertNotified('Reminder automatici: WhatsApp');
        $this->assertSame('whatsapp', $patient->fresh()->reminder_channel);

        // Sent with the template, at its time; no email.
        Mail::fake();
        Http::fake(['graph.facebook.com/*' => Http::sequence()
            ->push(['messages' => [['id' => 'wamid.1']]])
            ->push(['error' => ['code' => 131026]], 400)]);
        $this->appointment($patient, '2026-12-11 15:00');
        $this->travelTo(CarbonImmutable::parse('2026-12-10 18:00', 'Europe/Rome'));
        $this->artisan('gestionale:send-appointment-reminders')->assertSuccessful();

        Mail::assertNothingSent();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'https://graph.facebook.com/v21.0/123456/messages'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['to'] === '393331234567'
            && $request['template']['name'] === 'promemoria_appuntamento'
            && array_column($request['template']['components'][0]['parameters'], 'text')[0] === 'Mario'
            && array_column($request['template']['components'][0]['parameters'], 'text')[1] === 'domani, venerdì 11 dicembre, alle 15:00');
        $this->assertTrue(AccessLog::where('event', 'appointment_reminder_sent')->where('subject_id', $patient->id)->get()
            ->contains(fn (AccessLog $log) => ($log->properties['channel'] ?? null) === 'whatsapp'));

        // Refused by Meta: not marked as sent, tried again later.
        $other = $this->appointment($patient, '2026-12-11 16:00');
        $this->artisan('gestionale:send-appointment-reminders')->assertSuccessful();
        $this->assertNull($other->fresh()->reminder_sent_at);
    }

    #[Test]
    public function thePatientCanStopTheRemindersFromTheLink(): void
    {
        Mail::fake();
        $patient = $this->consenting(['first_name' => 'Mario', 'email' => 'mario@example.test']);
        $this->appointment($patient, '2026-12-11 15:00');
        $this->travelTo(CarbonImmutable::parse('2026-12-10 18:00', 'Europe/Rome'));
        $this->artisan('gestionale:send-appointment-reminders');

        // The link is under the message.
        $mail = Mail::sent(AppointmentReminderMail::class)->first();
        $this->assertStringStartsWith(url('/promemoria/'.$patient->getKey().'/disattiva'), $mail->stopUrl);
        $this->assertStringContainsString('Disattivali qui', $mail->render());
        auth()->logout();

        // Without a valid signature: nothing.
        $this->get(url('/promemoria/'.$patient->getKey().'/disattiva'))->assertForbidden();
        $this->post(url('/promemoria/'.$patient->getKey().'/disattiva'))->assertForbidden();

        // Opening the link only asks to confirm (the mail scanners open the links).
        $this->get($mail->stopUrl)->assertOk()->assertSee(['Gentile Mario', 'Disattiva i promemoria']);
        $this->assertTrue($patient->fresh()->auto_reminders);

        $this->post($mail->stopUrl)->assertOk()->assertSee('Promemoria disattivati');
        $patient->refresh();
        $this->assertFalse($patient->auto_reminders);
        $this->assertFalse($patient->hasConsent(ConsentType::APPOINTMENT_REMINDERS));
        $this->assertTrue(AccessLog::where('event', 'consent_revoked')->where('subject_id', $patient->id)->exists());
        $this->get($mail->stopUrl)->assertOk()->assertSee('Promemoria non attivi');

        // No more reminders.
        $this->appointment($patient, '2026-12-11 16:00');
        $this->artisan('gestionale:send-appointment-reminders');
        Mail::assertSent(AppointmentReminderMail::class, 1);
    }

    #[Test]
    public function aMinorsReminderGoesToTheParent(): void
    {
        Mail::fake();
        $luca = Patient::factory()->create(['first_name' => 'Luca', 'birth_date' => '2014-03-01', 'email' => 'luca@example.test', 'mobile' => '333 000 1111']);
        $this->assertTrue($luca->isMinor());

        // No parent with an email: the consent does not turn them on.
        PatientConsent::create(['patient_id' => $luca->id, 'consent_type_id' => ConsentType::where('key', ConsentType::APPOINTMENT_REMINDERS)->value('id'), 'granted_at' => now()]);
        $this->assertFalse($luca->fresh()->auto_reminders);
        $this->assertNull($luca->reminderContact('email'));

        $luca->representatives()->create(['role' => 'other', 'first_name' => 'Zio', 'last_name' => 'Bianchi', 'fiscal_code' => 'BNCZIO70A01H501X', 'email' => 'zio@example.test']);
        $luca->representatives()->create(['role' => 'parent', 'first_name' => 'Anna', 'last_name' => 'Bianchi', 'fiscal_code' => 'BNCNNA80A41H501X', 'email' => 'anna@example.test', 'mobile' => '333 222 3333']);
        $this->assertSame('anna@example.test', $luca->reminderContact('email')['email']);   // the parent first
        $this->assertSame('393332223333', $luca->reminderContact('whatsapp')['whatsapp']);

        Livewire::withQueryParams(['tab' => 'appuntamenti'])->test(ViewPatient::class, ['record' => $luca->getRouteKey()])
            ->call('setAutoReminders', true)->assertNotified('Reminder automatici attivati')
            ->assertSee('li riceve Anna, genitore');

        $this->appointment($luca, '2026-12-11 15:00');
        $this->travelTo(CarbonImmutable::parse('2026-12-10 18:00', 'Europe/Rome'));
        $this->artisan('gestionale:send-appointment-reminders');

        Mail::assertSent(AppointmentReminderMail::class, 1);
        $mail = Mail::sent(AppointmentReminderMail::class)->first();
        $this->assertTrue($mail->hasTo('anna@example.test'));
        $this->assertFalse($mail->hasTo('luca@example.test'));
        $this->assertSame('Promemoria appuntamento di Luca: venerdì 11 dicembre alle 15:00', $mail->envelope()->subject);
        $html = $mail->render();
        $this->assertStringContainsString('Gentile Anna', $html);
        $this->assertStringContainsString('le ricordiamo l’appuntamento di Luca: domani, venerdì 11 dicembre, alle 15:00', $html);

        // The page of the link speaks to the parent.
        auth()->logout();
        $this->get($mail->stopUrl)->assertOk()->assertSee(['Gentile Anna', 'appuntamenti di Luca']);

        // The manual recap too.
        $this->actingAs($this->user);
        $page = Livewire::withQueryParams(['tab' => 'appuntamenti'])->test(ViewPatient::class, ['record' => $luca->getRouteKey()]);
        $recap = $page->instance()->appointmentsReminderMessage('all');
        $this->assertStringStartsWith('Gentile Anna, ecco gli appuntamenti di Luca:', $recap['message']);
        $this->assertSame('https://wa.me/393332223333?text='.rawurlencode('Ciao'), $page->instance()->sendAppointmentsReminder('all', 'whatsapp', 'Ciao'));
    }

    #[Test]
    public function anAdultWithALegalRepresentativeGetsThemThroughTheRepresentative(): void
    {
        Mail::fake();
        $giulia = $this->consenting(['first_name' => 'Giulia', 'email' => 'giulia@example.test']);
        $this->assertFalse($giulia->remindsRepresentative());
        $this->assertSame('giulia@example.test', $giulia->reminderContact('email')['email']);

        $giulia->representatives()->create(['role' => 'support_administrator', 'first_name' => 'Paolo', 'last_name' => 'Neri', 'fiscal_code' => 'NREPLA70A01H501X', 'email' => 'paolo@example.test']);
        $this->assertTrue($giulia->remindsRepresentative());
        $this->assertSame(['name' => 'Paolo', 'role' => 'amministratore di sostegno'], array_intersect_key($giulia->reminderContact('email'), ['name' => 1, 'role' => 1]));

        $this->appointment($giulia, '2026-12-11 15:00');
        $this->travelTo(CarbonImmutable::parse('2026-12-10 18:00', 'Europe/Rome'));
        $this->artisan('gestionale:send-appointment-reminders');

        $mail = Mail::sent(AppointmentReminderMail::class)->sole();
        $this->assertTrue($mail->hasTo('paolo@example.test'));
        $this->assertFalse($mail->hasTo('giulia@example.test'));
        $this->assertStringContainsString('Gentile Paolo', $html = $mail->render());
        $this->assertStringContainsString('l’appuntamento di Giulia', $html);
    }
}
