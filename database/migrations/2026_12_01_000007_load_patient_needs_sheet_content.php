<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Esame dei bisogni del paziente": the "Scheda di valutazione fisioterapica" in place of
 * the placeholder text (database/data/evaluation-sheets/esame-bisogni.html, already
 * sanitized). A sheet already changed on this database is left as it is; a missing one is created.
 */
return new class extends Migration
{
    private const NAME = 'Esame dei bisogni del paziente';

    public function up(): void
    {
        $content = file_get_contents(database_path('data/evaluation-sheets/esame-bisogni.html'));
        $sheet = DB::table('evaluation_templates')->where('name', self::NAME)->first();

        if (! $sheet) {
            DB::table('evaluation_templates')->insert([
                'name' => self::NAME,
                'content' => $content,
                'is_default' => ! DB::table('evaluation_templates')->where('is_default', true)->exists(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } elseif (str_contains((string) $sheet->content, 'Lorem ipsum')) {
            DB::table('evaluation_templates')->where('id', $sheet->id)->update(['content' => $content, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // The content is kept: going back would erase the sheet's text.
    }
};
