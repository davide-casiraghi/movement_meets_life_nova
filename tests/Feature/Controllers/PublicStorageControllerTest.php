<?php

namespace Tests\Feature\Controllers;

use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** "/storage/…" when the images of the website are in the public bucket (Laravel Cloud). */
class PublicStorageControllerTest extends TestCase
{
    #[Test]
    public function withTheBucketTheOldAddressesGoToIt(): void
    {
        config(['filesystems.disks.public' => [
            'driver' => 's3', 'key' => 'k', 'secret' => 's', 'bucket' => 'mml-public', 'region' => 'auto',
            'endpoint' => 'https://example.r2.cloudflarestorage.com', 'url' => 'https://cdn.example.test',
        ]]);
        Storage::forgetDisk('public');

        $this->get('/storage/uploads/schiena-ab12cd.jpg')
            ->assertStatus(301)
            ->assertRedirect('https://cdn.example.test/uploads/schiena-ab12cd.jpg');

        $this->get('/storage/../.env')->assertNotFound();
    }

    #[Test]
    public function withTheFolderOfTheServerAMissingImageIsNotFound(): void
    {
        $this->get('/storage/uploads/non-esiste.jpg')->assertNotFound();
    }
}
