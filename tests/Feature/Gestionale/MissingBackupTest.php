<?php

namespace Tests\Feature\Gestionale;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MissingBackupTest extends TestCase
{
    /** Without a password the backup refuses to run (exit code 1): enough to see whether it was tried. */
    #[Test]
    #[DataProvider('latestBackups')]
    public function theBackupIsTriedAgainOnlyIfTheOneOfTheNightIsMissing(?string $latest, bool $tried): void
    {
        $this->travelTo('2027-01-01 03:30:00');
        config(['backup.backup.destination.disks' => ['private'], 'backup.backup.name' => 'Site', 'backup.backup.password' => null, 'backup.backup.bucket_files' => false]);
        Storage::fake('private');
        if ($latest) {
            Storage::disk('private')->put("Site/{$latest}.zip", 'zip');
        }

        $this->assertSame($tried ? 1 : 0, Artisan::call('gestionale:backup', ['--if-missing' => true]), Artisan::output());
    }

    public static function latestBackups(): array
    {
        return [
            'no backup' => [null, true],
            'only the night before' => ['2026-12-31-02-30-32', true],
            'the evening before, with Backup now' => ['2026-12-31-22-21-22', true],
            'tonight' => ['2027-01-01-02-30-32', false],
        ];
    }

    #[Test]
    public function notTriedWhileBackupNowIsPending(): void
    {
        $this->travelTo('2027-01-01 03:30:00');
        config(['backup.backup.destination.disks' => ['private'], 'backup.backup.name' => 'Site', 'backup.backup.password' => null, 'backup.backup.bucket_files' => true]);
        Storage::fake('private');
        \App\Services\Gestionale\BackupRequests::request();

        $this->assertSame(0, Artisan::call('gestionale:backup', ['--if-missing' => true]));
    }

    #[Test]
    public function theLocksOfTheEmailTasksExpireSoonIfTheServerStops(): void
    {
        $locks = collect($this->app->make(Schedule::class)->events())
            ->filter(fn (Event $event) => $event->withoutOverlapping && str_starts_with((string) $event->description, 'gestionale:send-'));

        $this->assertCount(3, $locks);
        foreach ($locks as $event) {
            $this->assertSame(10, $event->expiresAt, $event->description);
        }
    }
}
