<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

/**
 * "/storage/…": the images of the website written with this address (texts of the posts, views).
 * On a server with the "public" folder (Cloudways) the web server answers before Laravel. On
 * Laravel Cloud the images are in the public bucket (disk "public"): sent there.
 */
class PublicStorageController extends Controller
{
    public function __invoke(string $path): RedirectResponse
    {
        // A local disk has no other address: the file is missing (and a redirect would loop).
        abort_if(config('filesystems.disks.public.driver') === 'local', 404);
        abort_if(str_contains($path, '..'), 404);

        return redirect()->away(Storage::disk('public')->url($path), 301)
            ->header('Cache-Control', 'public, max-age=86400');
    }
}
