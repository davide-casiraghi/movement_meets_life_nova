<?php

namespace App\Http\Controllers\Gestionale;

use App\Http\Controllers\Controller;
use App\Models\EvaluationTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * An image uploaded in the editor of the evaluation sheets ("Inserisci
 * immagine"). The files are kept outside the public folder and served here,
 * behind the gestionale login and 2FA.
 *
 * The address has no file extension (/gestionale/editor/immagini/<uuid>): on
 * Cloudways, Varnish treats the addresses ending in .jpg/.png as static files
 * and drops the cookies, so the login is lost and the image never arrives.
 */
class TemplateImageController extends Controller
{
    public const DIRECTORY = 'template-images';

    /** Private files of the gestionale (see config/filesystems.php). */
    public const DISK = 'private';

    public const EXTENSIONS = ['jpg', 'png', 'gif', 'webp'];

    /** The address of an uploaded image ("<uuid>.<ext>" or "<uuid>"), without the extension. */
    public static function url(string $image): string
    {
        return route('filament.gestionale.template-images.show', ['image' => pathinfo($image, PATHINFO_FILENAME)], absolute: false);
    }

    /** "/gestionale/editor/immagini/<uuid>.<ext>" (the old addresses) to the address without the extension. */
    public static function withoutExtensions(string $html): string
    {
        return preg_replace('#(/gestionale/editor/immagini/[a-f0-9-]{36})\.(?:jpg|png|gif|webp)\b#i', '$1', $html);
    }

    public function __invoke(Request $request, string $image): Response
    {
        abort_unless($request->user()?->can('viewAny', EvaluationTemplate::class), 403);

        // "<uuid>" (also "<uuid>.<ext>", the old addresses): the file is kept with its extension.
        $uuid = pathinfo($image, PATHINFO_FILENAME);
        $path = collect(self::EXTENSIONS)
            ->map(fn (string $extension) => self::DIRECTORY.'/'.$uuid.'.'.$extension)
            ->first(fn (string $path) => Storage::disk(self::DISK)->exists($path));
        abort_unless($path !== null, 404);

        return Storage::disk(self::DISK)->response($path, null, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
