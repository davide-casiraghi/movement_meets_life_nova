<?php

namespace App\Repositories;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The database backups written by spatie/laravel-backup (gestionale:backup): the .zip files in
 * the folder backup.backup.name of the first disk of backup.backup.destination.disks.
 * Read from the config, never from env(): with "php artisan config:cache" env() returns null
 * outside the config files, and the list would be empty.
 */
class DatabaseBackupRepository
{
    /**
     * The names of the backup files, the latest first.
     *
     * @return list<string>
     */
    public function getAll(): array
    {
        $files = array_filter($this->disk()->files($this->folder()), fn (string $file) => str_ends_with($file, '.zip'));
        $names = array_map('basename', $files);
        rsort($names);

        return array_values($names);
    }

    /** The size in bytes of a backup of the folder of the backups. */
    public function size(string $file_name): int
    {
        return $this->disk()->size($this->path($file_name));
    }

    public function downloadFile(string $file_name): StreamedResponse
    {
        return $this->disk()->download($this->path($file_name));
    }

    public function delete(string $file_name): void
    {
        $this->disk()->delete($this->path($file_name));
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('backup.backup.destination.disks')[0] ?? 'local');
    }

    private function folder(): string
    {
        return (string) config('backup.backup.name');
    }

    /** Only an existing backup of the folder of the backups (no "../"), otherwise 404. */
    private function path(string $file_name): string
    {
        abort_unless(str_ends_with($file_name, '.zip') && $file_name === basename($file_name), 404);
        $path = $this->folder().'/'.$file_name;
        abort_unless($this->disk()->exists($path), 404);

        return $path;
    }
}
