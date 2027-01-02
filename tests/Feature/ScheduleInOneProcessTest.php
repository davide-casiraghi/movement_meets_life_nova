<?php

namespace Tests\Feature;

use App\Mail\ScheduledMessageMail;
use App\Models\Patient;
use App\Models\ScheduledMessage;
use App\Models\User;
use App\Services\Gestionale\BackupRequests;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** On Laravel Cloud the server has 512 MB: a process for each task, during the backup, was too much. */
class ScheduleInOneProcessTest extends TestCase
{
    use RefreshDatabase;

    private function event(string $name): Event
    {
        return collect($this->app->make(Schedule::class)->events())
            ->sole(fn (Event $event) => $event->description === $name || str_ends_with((string) $event->command, $name));
    }

    #[Test]
    public function atAnOrdinaryMinuteNoOtherProcessStarts(): void
    {
        $this->travelTo('2027-01-02 02:31:00');
        Storage::fake('private');

        $due = collect($this->app->make(Schedule::class)->dueEvents($this->app))
            ->filter(fn (Event $event) => $event->filtersPass($this->app));

        $this->assertCount(2, $due);
        $this->assertContainsOnlyInstancesOf(CallbackEvent::class, $due);
    }

    #[Test]
    public function theScheduledMessagesAreStillSent(): void
    {
        Mail::fake();
        $patient = Patient::factory()->create(['email' => 'paziente@example.com']);
        $message = ScheduledMessage::create(['user_id' => User::factory()->create()->id, 'patient_id' => $patient->id, 'channel' => 'email', 'subject' => 'Ciao', 'body' => 'Testo', 'send_at' => now()->subMinute()]);

        $this->event('gestionale:send-scheduled-messages')->run($this->app);

        Mail::assertSent(ScheduledMessageMail::class, 1);
        $this->assertNotNull($message->fresh()->sent_at);
    }

    #[Test]
    public function backupNowStartsOnlyWhenAsked(): void
    {
        Storage::fake('private');
        $event = $this->event('gestionale:run-requested-backup');

        $this->assertFalse($event->filtersPass($this->app));
        BackupRequests::request();
        $this->assertTrue($event->filtersPass($this->app));
    }

    #[Test]
    public function aBucketThatCannotBeReadDoesNotStopTheOtherTasks(): void
    {
        Storage::shouldReceive('disk')->andThrow(new \RuntimeException('bucket'));

        $this->assertFalse($this->event('gestionale:run-requested-backup')->filtersPass($this->app));
    }

    /** Laravel Cloud runs "schedule:run --quiet": the output is still logged. */
    #[Test]
    public function theOutputIsLoggedOnLaravelCloudEvenIfQuiet(): void
    {
        $this->travelTo('2027-01-02 02:31:00');
        Storage::fake('private');
        Log::spy();
        $_SERVER['LARAVEL_CLOUD'] = '1';

        try {
            $this->app->make(\Illuminate\Contracts\Console\Kernel::class)->call('schedule:run', ['--quiet' => true]);
        } finally {
            unset($_SERVER['LARAVEL_CLOUD']);
        }

        Log::shouldHaveReceived('info')->with('Reminders: 0 email inviate.')->once();
        Log::shouldHaveReceived('info')->with('Scheduled messages: 0 email inviate.')->once();
    }
}
