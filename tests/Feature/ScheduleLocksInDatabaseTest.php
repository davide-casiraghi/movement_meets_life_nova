<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ScheduleLocksInDatabaseTest extends TestCase
{
    use RefreshDatabase;

    /** Laravel Cloud keeps the locks of the scheduler in the database (SCHEDULE_CACHE_DRIVER=database). */
    #[Test]
    public function theTasksWithoutOverlappingCanLockInTheDatabase(): void
    {
        $schedule = $this->app->make(Schedule::class)->useCache('database');

        $events = collect($schedule->events())->filter(fn (Event $event) => $event->withoutOverlapping);
        $this->assertNotEmpty($events);

        foreach ($events as $event) {
            $this->assertTrue($event->filtersPass($this->app), $event->command);
            $this->assertTrue($event->mutex->create($event), $event->command);
            $this->assertFalse($event->filtersPass($this->app), $event->command);
            $event->mutex->forget($event);
        }
        $this->assertSame(0, DB::table('cache_locks')->count());
    }
}
