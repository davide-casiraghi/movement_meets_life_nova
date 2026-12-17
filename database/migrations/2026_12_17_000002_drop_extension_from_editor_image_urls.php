<?php

use App\Http\Controllers\Gestionale\TemplateImageController;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * The images uploaded in the editor are now at /gestionale/editor/immagini/<uuid>,
 * without ".jpg"/".png" (on Cloudways Varnish drops the cookies of those addresses):
 * the sheets already saved get the new addresses. Only the address changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['evaluation_templates', 'exercises'] as $table) {
            DB::table($table)->where('content', 'like', '%/gestionale/editor/immagini/%')->orderBy('id')
                ->each(function (object $row) use ($table) {
                    $content = TemplateImageController::withoutExtensions($row->content);
                    if ($content !== $row->content) {
                        DB::table($table)->where('id', $row->id)->update(['content' => $content]);
                    }
                });
        }

        // The patients' evaluations are encrypted: decrypted and encrypted again, only the ones with an image.
        DB::table('patient_evaluations')->whereNotNull('content')->orderBy('id')
            ->each(function (object $row) {
                $content = Crypt::decryptString($row->content);
                $new = TemplateImageController::withoutExtensions($content);
                if ($new !== $content) {
                    DB::table('patient_evaluations')->where('id', $row->id)->update(['content' => Crypt::encryptString($new)]);
                }
            });
    }

    public function down(): void
    {
        // The old addresses still work (the route also accepts "<uuid>.<ext>").
    }
};
