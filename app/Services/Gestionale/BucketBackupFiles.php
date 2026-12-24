<?php

namespace App\Services\Gestionale;

use App\Models\AccountingExport;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * On Laravel Cloud the files are in the buckets (disks "private" and "public"), not on the server,
 * and spatie/laravel-backup only zips folders of the server: before the backup they are copied
 * into a temporary folder (deleted afterwards), so that the encrypted zip has them too.
 * Not the backups themselves, the accounting exports (kept 7 days) or temporary files.
 */
class BucketBackupFiles
{
    public const DISKS = ['private', 'public'];

    public static function enabled(): bool
    {
        return (bool) config('backup.backup.bucket_files');
    }

    public static function folder(): string
    {
        return storage_path('app/backup-bucket-files');
    }

    /** The top folders of a disk left out. */
    public static function excluded(string $disk): array
    {
        return $disk === 'private'
            ? [(string) config('backup.backup.name'), AccountingExport::FOLDER, 'backup-temp', 'backup-bucket-files', 'livewire-tmp', BackupRequests::FOLDER]
            : [];
    }

    /** @return iterable<string> the files of a disk that go in the backup */
    public static function files(string $disk): iterable
    {
        $excluded = self::excluded($disk);

        foreach (Storage::disk($disk)->allFiles() as $path) {
            $path = ltrim($path, '/');
            // An empty "folder" of the bucket (a name ending with "/") is not a file; nor "..".
            if ($path === '' || str_ends_with($path, '/') || in_array('..', explode('/', $path), true)) {
                continue;
            }
            if (! in_array(explode('/', $path)[0], $excluded, true)) {
                yield $path;
            }
        }
    }

    /**
     * Copies the files of the buckets into folder()/private and folder()/public.
     *
     * @return array{files: int, bytes: int}
     */
    public static function copy(): array
    {
        self::clean();
        $count = 0;
        $bytes = 0;

        foreach (self::DISKS as $disk) {
            $storage = Storage::disk($disk);
            File::ensureDirectoryExists(self::folder().'/'.$disk);

            foreach (self::files($disk) as $path) {
                $target = self::folder().'/'.$disk.'/'.$path;
                File::ensureDirectoryExists(dirname($target));
                $in = $storage->readStream($path);
                if (! $in) {
                    throw new \RuntimeException("File non leggibile nel bucket {$disk}: {$path}");
                }
                $out = @fopen($target, 'wb');
                if (! $out) {
                    throw new \RuntimeException("Impossibile scrivere la copia temporanea di {$disk}/{$path} in ".self::folder().': '.(error_get_last()['message'] ?? ''));
                }
                stream_copy_to_stream($in, $out);
                fclose($out);
                if (is_resource($in)) {
                    fclose($in);
                }
                $count++;
                $bytes += (int) filesize($target);
            }
        }

        return ['files' => $count, 'bytes' => $bytes];
    }

    public static function clean(): void
    {
        File::deleteDirectory(self::folder());
    }

    /**
     * "Large files": the largest files of the buckets that go in the backup.
     *
     * @return array<int, array{path: string, size: int}> e.g. "storage/app/public/uploads/a.jpg" for the site images
     */
    public static function largest(int $limit): array
    {
        $files = [];
        foreach (self::DISKS as $disk) {
            foreach (self::files($disk) as $path) {
                $files[] = ['path' => ($disk === 'public' ? 'storage/app/public/' : 'storage/app/').$path, 'size' => (int) Storage::disk($disk)->size($path)];
            }
        }

        usort($files, fn (array $a, array $b) => $b['size'] <=> $a['size'] ?: strcmp($a['path'], $b['path']));

        return array_slice($files, 0, $limit);
    }
}
