<?php

namespace App\Services;

use App\Repositories\DatabaseBackupRepository;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatabaseBackupService
{
    private DatabaseBackupRepository $databaseBackupRepository;

    /**
     * TagService constructor.
     *
     * @param  DatabaseBackupRepository  $databaseBackupRepository
     */
    public function __construct(
        DatabaseBackupRepository $databaseBackupRepository
    ) {
        $this->databaseBackupRepository = $databaseBackupRepository;
    }

    /**
     * Get all the db backup file names
     *
     * @return array
     */
    public function getDbBackups(): array
    {
        return $this->databaseBackupRepository->getAll();
    }

    /** The size of a backup, e.g. "258,6 KB" (base 1024, Italian decimal comma). */
    public function getDbBackupSize(string $fileName): string
    {
        return self::formatBytes($this->databaseBackupRepository->size($fileName));
    }

    /** 1 B, 258,6 KB, 3,2 MB. */
    public static function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $unit = 0;
        $size = (float) $bytes;
        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return ($unit === 0 ? (string) $bytes : number_format($size, 1, ',', '.')).' '.$units[$unit];
    }

    /**
     * "Large files": the largest files that go in the backup (the folders of config('backup.backup.source.files'),
     * without the excluded ones), the largest first.
     *
     * @return array<int, array{path: string, size: int}> path relative to the project folder
     */
    public function largestBackedUpFiles(int $limit = 20): array
    {
        if (\App\Services\Gestionale\BucketBackupFiles::enabled()) {
            return \App\Services\Gestionale\BucketBackupFiles::largest($limit);
        }

        $exclude = array_map(fn (string $path) => rtrim($path, '/').'/', config('backup.backup.source.files.exclude', []));
        $files = [];

        foreach (config('backup.backup.source.files.include', []) as $folder) {
            if (! is_dir($folder)) {
                continue;
            }
            $finder = \Symfony\Component\Finder\Finder::create()->files()->in($folder)->ignoreDotFiles(false)
                ->followLinks((bool) config('backup.backup.source.files.follow_links', false));
            foreach ($finder as $file) {
                $path = $file->getPathname();
                if (array_filter($exclude, fn (string $excluded) => str_starts_with($path, $excluded))) {
                    continue;
                }
                $files[] = ['path' => ltrim(\Illuminate\Support\Str::after($path, base_path()), '/'), 'size' => (int) $file->getSize()];
            }
        }

        usort($files, fn (array $a, array $b) => $b['size'] <=> $a['size'] ?: strcmp($a['path'], $b['path']));

        return array_slice($files, 0, $limit);
    }

    /**
     * Download the db backup file
     *
     * @param  string  $fileName
     * @return StreamedResponse
     */
    public function downloadDbBackupFile(string $fileName): StreamedResponse
    {
        return $this->databaseBackupRepository->downloadFile($fileName);
    }

    /**
     * Delete the db backup file
     *
     * @param  string  $fileName
     */
    public function deleteDbBackup(string $fileName): void
    {
        $this->databaseBackupRepository->delete($fileName);
    }
}
