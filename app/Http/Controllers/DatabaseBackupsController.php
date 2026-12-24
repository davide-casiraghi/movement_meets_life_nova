<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DatabaseBackupsController extends Controller
{
    /** The choices of "per pagina" (the first is the default). */
    public const PER_PAGE = [20, 40, 80];

    public function __construct(private DatabaseBackupService $databaseBackupService) {}

    /** The backups, the latest first, PER_PAGE per page. */
    public function index(Request $request): View
    {
        $perPage = in_array($request->integer('perPage'), self::PER_PAGE, true) ? $request->integer('perPage') : self::PER_PAGE[0];
        $files = $this->databaseBackupService->getDbBackups();
        $page = max(1, min($request->integer('page', 1), (int) ceil(count($files) / $perPage) ?: 1));

        $databaseBackupFiles = (new LengthAwarePaginator(
            array_slice($files, ($page - 1) * $perPage, $perPage),
            count($files),
            $perPage,
            $page,
            ['path' => $request->url(), 'pageName' => 'page'],
        ))->withQueryString();

        return view('dbBackupFiles.index', [
            'databaseBackupFiles' => $databaseBackupFiles,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE,
            // Only of the backups of this page.
            'sizes' => collect($databaseBackupFiles->items())->mapWithKeys(fn (string $file) => [$file => $this->databaseBackupService->getDbBackupSize($file)])->all(),
        ]);
    }

    /** "Large files": the 20 largest files that go in the backup. */
    public function largeFiles(\App\Services\BackupFileUsage $usage): View
    {
        $files = $this->databaseBackupService->largestBackedUpFiles(20);

        return view('dbBackupFiles.largeFiles', [
            // With where each file is used (and the link to it).
            'files' => array_map(fn (array $file) => $file + ['formatted' => DatabaseBackupService::formatBytes($file['size']), 'usage' => $usage->usage($file['path']), 'open' => self::publicUrl($file['path'])], $files),
        ]);
    }

    /**
     * The address of a file of the site (storage/app/public, disk "public"), to open it in the browser.
     * The files of the patients and the fatture passive are encrypted and private: null.
     */
    private static function publicUrl(string $path): ?string
    {
        if (! str_starts_with($path, 'storage/app/public/')) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url(\Illuminate\Support\Str::after($path, 'storage/app/public/'));
    }

    public function download(string $databaseBackupFileName): StreamedResponse
    {
        return $this->databaseBackupService->downloadDbBackupFile($databaseBackupFileName);
    }

    /** "Backup now": the same encrypted backup as the one of every night (gestionale:backup). */
    public function run(): RedirectResponse
    {
        // Laravel Cloud: too long for a web request (files of the buckets), run by the scheduler.
        if (\App\Services\Gestionale\BackupRequests::inBackground()) {
            if (\App\Services\Gestionale\BackupRequests::pending()) {
                return redirect()->route('databaseBackups.index')->with('success', 'Un backup è già in corso: ricarica la pagina tra qualche minuto.');
            }
            \App\Services\Gestionale\BackupRequests::request();

            return redirect()->route('databaseBackups.index')->with('success', 'Backup avviato: parte entro un minuto e richiede qualche minuto. Ricarica la pagina per vederlo nella lista.');
        }

        try {
            $ok = Artisan::call('gestionale:backup') === 0;
        } catch (Throwable $e) {
            report($e);
            $ok = false;
        }

        return redirect()->route('databaseBackups.index')->with(
            $ok ? 'success' : 'error',
            $ok ? 'Backup completato.' : 'Backup non riuscito: '.trim(Artisan::output() ?: 'vedi storage/logs/laravel.log.'),
        );
    }

    /** "Elimina selezionati". */
    public function destroyMany(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'string', 'distinct'],
        ], ['files.required' => 'Seleziona almeno un backup.']);

        foreach ($validated['files'] as $file) {
            $this->databaseBackupService->deleteDbBackup($file);
        }

        $count = count($validated['files']);

        return $this->backToList($request, $count === 1 ? '1 backup eliminato.' : "{$count} backup eliminati.");
    }

    /** Back to the list, on the same page and "per pagina". */
    private function backToList(Request $request, string $message): RedirectResponse
    {
        return redirect()->route('databaseBackups.index', array_filter($request->only('page', 'perPage')))
            ->with('success', $message);
    }
}
