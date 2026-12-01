<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The content of "Le mie schede" written in the editor, in place of the
 * placeholder text (database/data/evaluation-sheets/*.html, already sanitized).
 * A sheet already changed on this database is left as it is; a missing one is
 * created.
 */
return new class extends Migration
{
    private const SHEETS = [
        'Valutazione di Spalla' => ['spalla.html', '2026-12-01 09:41:06'],
        'Valutazione tunnel carpale' => ['tunnel-carpale.html', '2026-12-01 09:44:16'],
        'Valutazione di Lombosciatalgia ed ernia al disco' => ['lombosciatalgia.html', '2026-12-01 09:44:55'],
        'Valutazione Anca' => ['anca.html', '2026-12-01 09:43:43'],
        'Valutazione Incontinenza' => ['incontinenza.html', '2026-12-01 09:42:51'],
        'Valutazione post amputazione' => ['post-amputazione.html', '2026-12-01 09:42:23'],
    ];

    public function up(): void
    {
        foreach (self::SHEETS as $name => [$file, $updatedAt]) {
            $content = file_get_contents(database_path('data/evaluation-sheets/'.$file));
            $sheet = DB::table('evaluation_templates')->where('name', $name)->first();

            if (! $sheet) {
                DB::table('evaluation_templates')->insert([
                    'name' => $name,
                    'content' => $content,
                    'is_default' => false,
                    'created_at' => $updatedAt,
                    'updated_at' => $updatedAt,
                ]);

                continue;
            }

            // Only the sheets still holding the placeholder text.
            if (str_contains((string) $sheet->content, 'Lorem ipsum')) {
                DB::table('evaluation_templates')->where('id', $sheet->id)->update(['content' => $content, 'updated_at' => $updatedAt]);
            }
        }
    }

    public function down(): void
    {
        // The content is kept: going back would erase the sheets' text.
    }
};
