<?php

namespace App\Services\Gestionale;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * "Backup now" on Laravel Cloud: with the files of the buckets the backup takes longer than a web
 * request may last (Gateway time-out), so the button only asks for it and the scheduler runs it
 * within a minute (gestionale:run-requested-backup, from the console: no time limit). The request and
 * the result are small files of the bucket "private", seen by every server of the application.
 */
class BackupRequests
{
    public const DISK = 'private';

    public const FOLDER = 'backup-requests';

    /** A backup still "running" after this long has stopped (e.g. a deploy): a new one can be asked. */
    public const RUNNING_HOURS = 3;

    /** In the background only on Laravel Cloud; elsewhere "Backup now" runs it right away. */
    public static function inBackground(): bool
    {
        return BucketBackupFiles::enabled();
    }

    private static function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk(self::DISK);
    }

    public static function request(): void
    {
        self::disk()->put(self::FOLDER.'/requested', now()->toIso8601String());
    }

    public static function requested(): bool
    {
        return self::disk()->exists(self::FOLDER.'/requested');
    }

    /** Asked or running (for less than RUNNING_HOURS). */
    public static function pending(): bool
    {
        if (self::requested()) {
            return true;
        }
        $started = self::disk()->get(self::FOLDER.'/running');

        return filled($started) && CarbonImmutable::parse($started)->gt(now()->subHours(self::RUNNING_HOURS));
    }

    public static function start(): void
    {
        self::disk()->delete(self::FOLDER.'/requested');
        self::disk()->put(self::FOLDER.'/running', now()->toIso8601String());
    }

    public static function finish(bool $ok, string $output): void
    {
        self::disk()->put(self::FOLDER.'/last.json', json_encode(['ok' => $ok, 'at' => now()->toIso8601String(), 'output' => mb_substr(trim($output), 0, 500)]));
        self::disk()->delete(self::FOLDER.'/running');
    }

    /** @return array{ok: bool, at: string, output: string}|null the last backup asked with the button */
    public static function last(): ?array
    {
        $json = self::disk()->get(self::FOLDER.'/last.json');

        return $json ? json_decode($json, true) : null;
    }
}
