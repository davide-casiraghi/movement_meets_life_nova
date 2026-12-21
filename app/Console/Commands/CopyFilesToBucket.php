<?php

namespace App\Console\Commands;

use App\Http\Controllers\Gestionale\TemplateImageController;
use App\Models\PatientAttachment;
use App\Models\SignedDocument;
use App\Models\SupplierInvoice;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Finder\Finder;

/**
 * Moving to Laravel Cloud: copies the files of this server into a bucket of Laravel Cloud,
 * from server to server. "public": the images of the website (storage/app/public). "private":
 * the files of the gestionale (attachments and signed documents, already encrypted; fatture
 * passive; images of the editor; logo). The access key of the bucket is asked, not written in
 * the command (nor in the history of the shell). Files already there with the same size are
 * skipped: it can be run again (e.g. right before moving the domain).
 */
class CopyFilesToBucket extends Command
{
    protected $signature = 'files:copy-to-bucket
        {which : public (immagini del sito) o private (file del gestionale)}
        {--dry-run : Mostra cosa copierebbe, senza copiare}';

    protected $description = 'Copia i file di questo server in un bucket di Laravel Cloud';

    /** The folders of the private files, inside storage/app (the disk "private" of config/filesystems.php). */
    public const PRIVATE_FOLDERS = [
        PatientAttachment::FOLDER,
        SignedDocument::FOLDER,
        SupplierInvoice::FOLDER,
        TemplateImageController::DIRECTORY,
        'gestionale', // the logo of the studio (Impostazioni)
    ];

    public function handle(): int
    {
        $which = $this->argument('which');

        if (! in_array($which, ['public', 'private'], true)) {
            $this->components->error('Scrivi "public" oppure "private".');

            return self::INVALID;
        }

        $root = $which === 'public' ? storage_path('app/public') : storage_path('app');
        $files = $this->files($root, $which === 'public' ? null : self::PRIVATE_FOLDERS);

        $this->components->info(count($files).' file da '.$root.($which === 'private' ? ' ('.implode(', ', self::PRIVATE_FOLDERS).')' : ''));

        if ($files === []) {
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            foreach (array_slice($files, 0, 20) as $file) {
                $this->line('  '.$file);
            }
            $this->line(count($files) > 20 ? '  …' : '');

            return self::SUCCESS;
        }

        $this->line('Dati del bucket "'.$which.'": Laravel Cloud → Resources → Object storage → il bucket → Access keys → ⋯ → View credentials.');
        $bucket = $this->bucket(
            (string) $this->ask('Endpoint (https://…)'),
            (string) $this->ask('Nome del bucket'),
            (string) $this->ask('Access key ID'),
            (string) $this->secret('Secret access key (non viene mostrata mentre la scrivi)'),
        );

        [$copied, $skipped, $failed] = [0, 0, []];
        $bar = $this->output->createProgressBar(count($files));

        foreach ($files as $file) {
            $local = $root.'/'.$file;

            try {
                if ($bucket->exists($file) && $bucket->size($file) === filesize($local)) {
                    $skipped++;
                } else {
                    $stream = fopen($local, 'r');
                    $bucket->writeStream($file, $stream);
                    is_resource($stream) && fclose($stream);
                    $copied++;
                }
            } catch (\Throwable $e) {
                $failed[] = $file.': '.$e->getMessage();
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->components->info("Copiati: {$copied} · già presenti: {$skipped} · errori: ".count($failed));

        foreach (array_slice($failed, 0, 10) as $error) {
            $this->components->error($error);
        }

        return $failed === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * The files under $root (relative paths), only in $folders when given; no hidden files.
     *
     * @param  array<int, string>|null  $folders
     * @return array<int, string>
     */
    private function files(string $root, ?array $folders): array
    {
        $dirs = $folders === null
            ? [$root]
            : array_values(array_filter(array_map(fn (string $folder) => $root.'/'.$folder, $folders), 'is_dir'));

        if ($dirs === []) {
            return [];
        }

        $files = [];

        foreach ((new Finder)->files()->in($dirs)->ignoreDotFiles(true) as $file) {
            $files[] = ltrim(substr($file->getPathname(), strlen($root)), '/');
        }

        sort($files);

        return $files;
    }

    /** The bucket as a disk (S3-compatible, as Laravel Cloud configures it). */
    private function bucket(string $endpoint, string $bucket, string $key, string $secret): Filesystem
    {
        return Storage::build([
            'driver' => 's3',
            'key' => trim($key),
            'secret' => trim($secret),
            'bucket' => trim($bucket),
            'endpoint' => rtrim(trim($endpoint), '/'),
            'region' => 'auto',
            'use_path_style_endpoint' => false,
            'throw' => true,
        ]);
    }
}
