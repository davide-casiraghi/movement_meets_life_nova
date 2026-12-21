<?php

namespace Tests\Feature\Commands;

use App\Console\Commands\CopyFilesToBucket;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Moving to Laravel Cloud: "php artisan files:copy-to-bucket public|private". */
class CopyFilesToBucketTest extends TestCase
{
    #[Test]
    public function itCopiesOnlyTheFoldersOfThePrivateFilesAndAsksNothingInADryRun(): void
    {
        $this->assertSame(['patient-attachments', 'signed-documents', 'supplier-invoices', 'template-images', 'gestionale'], CopyFilesToBucket::PRIVATE_FOLDERS);

        $this->artisan('files:copy-to-bucket', ['which' => 'private', '--dry-run' => true])
            ->expectsOutputToContain('patient-attachments, signed-documents')
            ->assertSuccessful();
        $this->artisan('files:copy-to-bucket', ['which' => 'public', '--dry-run' => true])->assertSuccessful();
        $this->artisan('files:copy-to-bucket', ['which' => 'tutto'])->assertExitCode(2);
    }

    #[Test]
    public function thePrivateFilesAreOnThePrivateDisk(): void
    {
        $this->assertSame('private', \App\Models\PatientAttachment::DISK);
        $this->assertSame('private', \App\Models\SignedDocument::DISK);
        $this->assertSame('private', \App\Models\SupplierInvoice::DISK);
        $this->assertSame('private', \App\Support\Gestionale\Studio::LOGO_DISK);
        $this->assertSame('private', \App\Http\Controllers\Gestionale\TemplateImageController::DISK);
        // Here the same folder as before (on Laravel Cloud the bucket "private" takes its place).
        $this->assertSame(['driver' => 'local', 'root' => storage_path('app')], \Illuminate\Support\Arr::only(config('filesystems.disks.private'), ['driver', 'root']));
    }
}
