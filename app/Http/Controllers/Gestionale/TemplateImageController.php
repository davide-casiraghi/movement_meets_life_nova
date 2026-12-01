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
 */
class TemplateImageController extends Controller
{
    public const DIRECTORY = 'template-images';

    public function __invoke(Request $request, string $image): Response
    {
        abort_unless($request->user()?->can('viewAny', EvaluationTemplate::class), 403);

        $path = self::DIRECTORY.'/'.$image;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
