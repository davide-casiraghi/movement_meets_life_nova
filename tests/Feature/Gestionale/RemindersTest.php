<?php

namespace Tests\Feature\Gestionale;

use App\Http\Controllers\ReminderDoneController;
use App\Enums\ReminderRepeat;
use App\Filament\Pages\Reminders;
use App\Mail\ReminderMail;
use App\Mail\ScheduledMessageMail;
use App\Models\AccessLog;
use App\Models\Patient;
use App\Models\Reminder;
use App\Models\ScheduledMessage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RemindersTest extends TestCase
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
    }

    private function reminder(array $attributes = [], ?User $user = null): Reminder
    {
        return Reminder::create($attributes + [
            'user_id' => ($user ?? $this->user)->id,
            'title' => 'Chiamare il signor Rossi',
            'remind_at' => CarbonImmutable::parse('2026-12-10 09:00:00'),
            'channels' => ['email'],
            'repeat' => ReminderRepeat::Never,
        ]);
    }

    #[Test]
    public function theClockIconNextToTheTitleOpensTheRemindersAndTheScheduledMessages(): void
    {
        $this->assertFalse(Reminders::shouldRegisterNavigation());

        Livewire::test(Reminders::class)
            ->assertSee(['Reminders', 'Scheduled messages', 'Nuovo reminder', 'Mostra fatti', 'I tuoi promemoria personali'])
            // The "i" next to the title: automatic WhatsApp messages need the paid API.
            ->assertSee('WhatsApp Business Platform (API), con messaggi a pagamento: circa 0,025 € l’uno')
            ->assertDontSee('Nuovo messaggio')
            ->set('tab', 'scheduled')
            ->assertDontSee('I tuoi promemoria personali')
            ->assertSee(['Nuovo messaggio', 'Nessun messaggio programmato', 'Crea il primo con «Nuovo messaggio».'])
            ->assertDontSee('&amp;quot;', false)
            ->assertDontSee('Nuovo reminder');

        Livewire::withQueryParams(['tab' => 'other'])->test(Reminders::class)->assertSet('tab', 'reminders');

        $html = view('filament.gestionale.reminders-button')->render();
        $this->assertStringContainsString('href="'.Reminders::getUrl().'"', $html);
        $this->assertStringContainsString('gest-reminders-button', $html);
    }

    #[Test]
    public function aReminderIsCopiedPastedAndDeletedFromTheCalendar(): void
    {
        // 09:00 UTC = 10:00 in Rome; done, to see that the copy is to do again.
        $reminder = $this->reminder(['description' => 'Per la fattura', 'repeat' => ReminderRepeat::Day, 'done_at' => now()]);
        $page = Livewire::test(Reminders::class);
        $at = fn (string $time) => CarbonImmutable::parse($time, 'Europe/Rome')->toIso8601String();

        $page->call('pasteReminder', $reminder->id, $at('2026-12-11 15:00'))->assertReturned(true)->assertNotified('Reminder incollato');
        $copy = Reminder::whereKeyNot($reminder->id)->sole();
        $this->assertSame('2026-12-11 14:00', $copy->remind_at->format('Y-m-d H:i')); // UTC
        $this->assertSame(['Chiamare il signor Rossi', 'Per la fattura', ['email'], $reminder->repeat, $this->user->id], [$copy->title, $copy->description, $copy->channels, $copy->repeat, $copy->user_id]);
        $this->assertNull($copy->done_at);

        // A day of the month view: the time of the reminder.
        $page->call('pasteReminder', $reminder->id, '2026-12-14')->assertReturned(true);
        $this->assertTrue(Reminder::where('remind_at', CarbonImmutable::parse('2026-12-14 10:00', 'Europe/Rome')->utc())->exists());

        // Its 30 minutes are taken by another reminder, or past the end of the day: it does not fit.
        $page->call('pasteReminder', $reminder->id, $at('2026-12-11 15:15'))->assertReturned(false)->assertNotified('Il reminder non ci sta');
        $page->call('pasteReminder', $reminder->id, $at('2026-12-11 22:45'))->assertReturned(false)->assertNotified('Il reminder non ci sta');
        $this->assertSame(3, Reminder::count());

        // Someone else's reminder is neither pasted nor deleted.
        $other = $this->reminder([], User::factory()->create());
        $page->call('pasteReminder', $other->id, $at('2026-12-12 10:00'))->assertReturned(false);
        $this->assertSame(4, Reminder::count());

        // "Cancella": with the confirmation.
        $page->mountAction('removeReminder', ['id' => $copy->id])->callMountedAction()->assertNotified('Reminder eliminato');
        $this->assertNull($copy->fresh());
        $this->assertNotNull($other->fresh());
    }

    #[Test]
    public function aReminderIsCreatedInTheCalendarAndSeenOnlyByItsOwner(): void
    {
        Livewire::test(Reminders::class)
            ->mountAction('createReminder', ['start' => '2026-12-10T09:00:00+01:00'])
            ->assertSchemaStateSet(['remind_at' => '2026-12-10 08:00', 'channels' => ['email'], 'repeat' => ReminderRepeat::Never, 'done' => false])
            ->setActionData(['title' => 'Chiamare il signor Rossi', 'description' => 'Per il controllo del ginocchio', 'channels' => ['email', 'whatsapp'], 'repeat' => '1h'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertDispatched('gestionale-reminders-refresh');

        $reminder = Reminder::sole();
        $this->assertSame([$this->user->id, 'Chiamare il signor Rossi', ['email', 'whatsapp'], ReminderRepeat::Hour], [$reminder->user_id, $reminder->title, $reminder->channels, $reminder->repeat]);
        $this->assertSame('2026-12-10 08:00:00', $reminder->remind_at->format('Y-m-d H:i:s'));
        $this->assertEquals($reminder->remind_at, $reminder->next_notification_at);
        // Title and description are encrypted in the database and written to the access log.
        $row = DB::table('reminders')->first();
        $this->assertStringNotContainsString('Rossi', $row->title);
        $this->assertStringNotContainsString('ginocchio', $row->description);
        $this->assertTrue(AccessLog::where('subject_type', Reminder::class)->where('event', 'created')->exists());

        $events = Livewire::test(Reminders::class)->instance()->getReminders('2026-12-07T00:00:00+01:00', '2026-12-14T00:00:00+01:00');
        $this->assertSame([['Chiamare il signor Rossi', '2026-12-10T09:00:00+01:00']], array_map(fn ($e) => [$e['title'], $e['start']], $events));

        // Another user does not see it and cannot open or move it.
        $other = User::factory()->create();
        $other->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($other);
        $page = Livewire::test(Reminders::class);
        $this->assertSame([], $page->instance()->getReminders('2026-12-07T00:00:00+01:00', '2026-12-14T00:00:00+01:00'));
        $this->assertFalse($page->instance()->moveReminder($reminder->id, '2026-12-11T09:00:00+01:00'));
        $page->mountAction('editReminder', ['id' => $reminder->id])->assertActionNotMounted('editReminder');
    }

    #[Test]
    public function aReminderIsMarkedDoneMovedAndDeleted(): void
    {
        $reminder = $this->reminder(['repeat' => ReminderRepeat::Day]);

        Livewire::test(Reminders::class)
            ->mountAction('editReminder', ['id' => $reminder->id])
            ->assertSchemaStateSet(['title' => 'Chiamare il signor Rossi', 'done' => false, 'repeat' => ReminderRepeat::Day])
            ->setActionData(['done' => true])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $reminder->refresh();
        $this->assertNotNull($reminder->done_at);
        $this->assertNull($reminder->next_notification_at);

        $page = Livewire::test(Reminders::class);
        $event = $page->instance()->getReminders('2026-12-07T00:00:00+01:00', '2026-12-14T00:00:00+01:00')[0];
        // Done: green (to do: light yellow).
        $this->assertSame(['✓ Chiamare il signor Rossi', '#bbf7d0'], [$event['title'], $event['backgroundColor']]);
        $this->assertSame([], $page->instance()->getReminders('2026-12-07T00:00:00+01:00', '2026-12-14T00:00:00+01:00', showDone: false));

        // Not done again and moved: it will be notified at the new time.
        $reminder->update(['done_at' => null]);
        $this->assertTrue($page->instance()->moveReminder($reminder->id, '2026-12-11T10:30:00+01:00'));
        $reminder->refresh();
        $this->assertSame(['2026-12-11 09:30:00', '2026-12-11 09:30:00'], [$reminder->remind_at->format('Y-m-d H:i:s'), $reminder->next_notification_at->format('Y-m-d H:i:s')]);

        $page->mountAction('editReminder', ['id' => $reminder->id])
            ->callAction('deleteReminder');
        $this->assertSame(0, Reminder::count());
    }

    #[Test]
    public function theNotificationsAreSentByEmailAndAgainUntilDone(): void
    {
        Mail::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-10 09:00:00'));

        $repeated = $this->reminder(['repeat' => ReminderRepeat::Hour]);
        $once = $this->reminder(['title' => 'Una volta']);
        $whatsapp = $this->reminder(['title' => 'Solo WhatsApp', 'channels' => ['whatsapp']]);
        $done = $this->reminder(['title' => 'Fatto', 'done_at' => now()]);
        $later = $this->reminder(['title' => 'Più tardi', 'remind_at' => CarbonImmutable::parse('2026-12-10 18:00:00')]);
        $other = User::factory()->create();
        $this->reminder(['title' => 'Di un altro'], $other);

        $this->artisan('gestionale:send-reminders')->assertSuccessful();

        Mail::assertSent(ReminderMail::class, 3);
        Mail::assertSent(ReminderMail::class, fn (ReminderMail $mail) => $mail->hasTo($this->user->email) && $mail->reminder->is($repeated) && str_contains($mail->time, '10 dicembre 2026, 10:00'));
        Mail::assertSent(ReminderMail::class, fn (ReminderMail $mail) => $mail->hasTo($other->email));
        Mail::assertNotSent(ReminderMail::class, fn (ReminderMail $mail) => in_array($mail->reminder->title, ['Solo WhatsApp', 'Fatto', 'Più tardi'], true));

        // Every hour until done; once: no more; WhatsApp only (not active yet): not sent, but notified.
        $this->assertSame('2026-12-10 10:00:00', $repeated->refresh()->next_notification_at->format('Y-m-d H:i:s'));
        $this->assertNull($once->refresh()->next_notification_at);
        $this->assertNotNull($whatsapp->refresh()->last_notified_at);
        $this->assertNull($done->refresh()->last_notified_at);
        $this->assertNull($later->refresh()->last_notified_at);

        Mail::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00'));
        $this->artisan('gestionale:send-reminders')->assertSuccessful();
        Mail::assertSent(ReminderMail::class, 1);

        $repeated->update(['done_at' => now()]);
        Mail::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-10 11:00:00'));
        $this->artisan('gestionale:send-reminders')->assertSuccessful();
        Mail::assertNothingSent();
    }

    #[Test]
    public function aMessageIsScheduledForAPatientAndSentByEmailAtItsTime(): void
    {
        Mail::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00'));
        $patient = Patient::factory()->create(['first_name' => 'Mario', 'last_name' => 'Rossi', 'email' => 'mario@example.com']);

        Livewire::test(Reminders::class)
            ->set('tab', 'scheduled')
            ->mountAction('createMessage')
            ->assertFormFieldVisible('subject')
            ->setActionData(['patient_id' => $patient->id, 'channel' => 'email', 'subject' => 'Esercizi', 'send_at' => '2026-12-10 10:00:00', 'body' => 'Ricordati gli esercizi di oggi'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertSee(['Rossi Mario', 'Ricordati gli esercizi di oggi', 'Programmato', 'Modifica']);

        $message = ScheduledMessage::sole();
        $this->assertSame([$this->user->id, 'email', 'Esercizi'], [$message->user_id, $message->channel, $message->subject]);
        $this->assertStringNotContainsString('esercizi', DB::table('scheduled_messages')->value('body'));
        $this->assertTrue(AccessLog::where('subject_type', ScheduledMessage::class)->where('event', 'created')->exists());

        // Not yet: nothing sent.
        $this->artisan('gestionale:send-scheduled-messages')->assertSuccessful();
        Mail::assertNothingSent();

        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00'));
        $this->artisan('gestionale:send-scheduled-messages')->assertSuccessful();
        Mail::assertSent(ScheduledMessageMail::class, fn (ScheduledMessageMail $mail) => $mail->hasTo('mario@example.com') && $mail->firstName === 'Mario' && $mail->body === 'Ricordati gli esercizi di oggi' && $mail->envelope()->subject === 'Esercizi');
        $this->assertTrue($message->refresh()->isSent());

        // Sent once only; a sent message cannot be changed.
        Mail::fake();
        $this->artisan('gestionale:send-scheduled-messages')->assertSuccessful();
        Mail::assertNothingSent();
        Livewire::test(Reminders::class)->set('tab', 'scheduled')
            ->assertSee('Inviato')
            ->mountAction('editMessage', ['id' => $message->id])->assertActionNotMounted('editMessage');
    }

    #[Test]
    public function theChannelNeedsTheContactOfThePatientAndWhatsappIsSentByHand(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00'));
        $noContacts = Patient::factory()->create(['email' => null, 'mobile' => null]);
        $patient = Patient::factory()->create(['mobile' => '333 1234567']);

        Livewire::test(Reminders::class)
            ->set('tab', 'scheduled')
            ->mountAction('createMessage')
            ->setActionData(['patient_id' => $noContacts->id, 'channel' => 'email', 'send_at' => '2026-12-10 10:00:00', 'body' => 'Ciao'])
            ->callMountedAction()
            ->assertHasActionErrors(['channel'])
            ->setActionData(['channel' => 'whatsapp'])
            ->callMountedAction()
            ->assertHasActionErrors(['channel'])
            ->assertFormFieldHidden('subject')
            ->setActionData(['patient_id' => $patient->id, 'body' => 'A domani alle 10', 'subject' => 'Ignorato'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $message = ScheduledMessage::sole();
        // A WhatsApp message has no subject.
        $this->assertNull($message->subject);
        $this->assertStringStartsWith('Messaggio', (new ScheduledMessageMail('Mario', 'Studio', 'Testo'))->envelope()->subject);
        Mail::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00'));
        $this->artisan('gestionale:send-scheduled-messages')->assertSuccessful();
        Mail::assertNothingSent();

        // At its time: "Da inviare su WhatsApp" with the text ready; opened, it is marked as sent.
        $this->assertSame('https://wa.me/393331234567?text=A%20domani%20alle%2010', $message->refresh()->whatsappUrl());
        Livewire::test(Reminders::class)
            ->set('tab', 'scheduled')
            ->assertSee(['Da inviare su WhatsApp', 'Apri WhatsApp'])
            ->call('markWhatsappSent', $message->id)
            ->assertSee('Inviato');
        $this->assertTrue($message->refresh()->isSent());
    }

    #[Test]
    public function theMessagesAreSeenOnlyByTheirAuthorAndCanBeDeletedBeforeSending(): void
    {
        $patient = Patient::factory()->create();
        $message = ScheduledMessage::create(['user_id' => $this->user->id, 'patient_id' => $patient->id, 'channel' => 'email', 'body' => 'Segreto', 'send_at' => now()->addDay()]);

        $other = User::factory()->create();
        $other->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($other);
        Livewire::test(Reminders::class)->set('tab', 'scheduled')
            ->assertDontSee('Segreto')
            ->mountAction('deleteMessage', ['id' => $message->id])->assertActionNotMounted('deleteMessage');

        $this->actingAs($this->user);
        Livewire::test(Reminders::class)->set('tab', 'scheduled')
            ->assertSee('Segreto')
            ->mountAction('deleteMessage', ['id' => $message->id])
            ->callMountedAction()
            ->assertDontSee('Segreto');
        $this->assertSame(0, ScheduledMessage::count());
    }

    #[Test]
    public function segnaComeFattoInTheEmailMarksTheReminderDoneWithoutLoggingIn(): void
    {
        Mail::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00'));
        $reminder = Reminder::create(['user_id' => $this->user->id, 'title' => 'Chiamare il signor Rossi', 'remind_at' => now(), 'channels' => ['email'], 'repeat' => '1h']);

        $this->artisan('gestionale:send-reminders')->assertSuccessful();
        $url = null;
        Mail::assertSent(ReminderMail::class, function (ReminderMail $mail) use (&$url) {
            $url = $mail->url;

            return str_contains($mail->render(), 'Segna come fatto') && ! str_contains($mail->render(), 'Apri i reminders');
        });

        // Logged out: the link opens the page, which sends the POST by itself; only the POST marks it done
        // (the link scanners of the mail services only open the link).
        auth()->logout();
        $this->get($url)->assertOk()->assertSee(['Segna come fatto', 'Chiamare il signor Rossi', 'reminder-done'], false);
        $this->assertFalse($reminder->refresh()->isDone());

        $this->post($url)->assertOk()->assertSee('Reminder segnato come fatto');
        $reminder->refresh();
        $this->assertTrue($reminder->isDone());
        $this->assertNull($reminder->next_notification_at);
        $this->assertTrue(AccessLog::where('subject_type', Reminder::class)->where('event', 'updated')->where('user_id', $this->user->id)->exists());
        $this->assertGuest();

        // Again: already done. No more notifications.
        $this->post($url)->assertOk()->assertSee('già segnato come fatto');
        Mail::fake();
        $this->travel(2)->hours();
        $this->artisan('gestionale:send-reminders')->assertSuccessful();
        Mail::assertNothingSent();

        // A link changed (to another reminder) or expired does not work.
        $other = Reminder::create(['user_id' => $this->user->id, 'title' => 'Altro', 'remind_at' => now(), 'channels' => ['email'], 'repeat' => 'never']);
        $this->post(str_replace('/'.$reminder->id.'/', '/'.$other->id.'/', $url))->assertForbidden();
        $this->assertFalse($other->refresh()->isDone());
        $this->travel(ReminderDoneController::DAYS + 1)->days();
        $this->post($url)->assertForbidden();
    }

    #[Test]
    public function segnaComeFattoWorksWhileTheSiteIsDown(): void
    {
        $reminder = Reminder::create(['user_id' => $this->user->id, 'title' => 'Fattura', 'remind_at' => now(), 'channels' => ['email'], 'repeat' => 'never']);
        auth()->logout();
        $this->artisan('down');

        try {
            $this->post(ReminderDoneController::url($reminder))->assertOk();
            $this->get('/')->assertStatus(503);
        } finally {
            $this->artisan('up');
        }
        $this->assertTrue($reminder->refresh()->isDone());
    }
}
