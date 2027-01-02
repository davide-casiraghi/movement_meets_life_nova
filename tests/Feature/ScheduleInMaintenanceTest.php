<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ScheduleInMaintenanceTest extends TestCase
{
    #[Test]
    public function theGestionaleTasksRunEvenWhileTheSiteIsDown(): void
    {
        $events = collect($this->app->make(Schedule::class)->events())
            ->mapWithKeys(fn (Event $event) => [$event->command ? strtok(Str::after($event->command, "'artisan' "), ' ') : $event->description => $event->runsInMaintenanceMode()]);

        // Backups, reminders and scheduled messages: also during "php artisan down".
        foreach (['gestionale:backup', 'backup:clean', 'backup:monitor', 'gestionale:send-reminders', 'gestionale:send-scheduled-messages', 'gestionale:send-appointment-reminders'] as $command) {
            $this->assertTrue($events[$command], $command);
        }
        // The tasks of the public site stop.
        $this->assertFalse($events['sitemap:generate']);
        $this->assertFalse($events['mail:sendEmailToExpiringEventsOrganizers']);
    }
}
