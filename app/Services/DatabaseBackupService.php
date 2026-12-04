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
        $bytes = $this->databaseBackupRepository->size($fileName);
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
