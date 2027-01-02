<?php

namespace Tests\Feature;

use App\Services\Gestionale\BackupRequests;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ScheduleLocksInDatabaseTest extends TestCase
{
    use RefreshDatabase;

    /** Laravel Cloud keeps the locks of the scheduler in the database (SCHEDULE_CACHE_DRIVER=database). */
    #[Test]
    public function theTasksWithoutOverlappingCanLockInTheDatabase(): void
    {
        Storage::fake('private');
        BackupRequests::request();

        $schedule = $this->app->make(Schedule::class)->useCache('database');

        $events = collect($schedule->events())->filter(fn (Event $event) => $event->withoutOverlapping);
        $this->assertNotEmpty($events);

        foreach ($events as $event) {
            $this->assertTrue($event->filtersPass($this->app), $event->getSummaryForDisplay());
            $this->assertTrue($event->mutex->create($event), $event->getSummaryForDisplay());
            $this->assertFalse($event->filtersPass($this->app), $event->getSummaryForDisplay());
            $event->mutex->forget($event);
        }
        $this->assertSame(0, DB::table('cache_locks')->count());
    }
}
