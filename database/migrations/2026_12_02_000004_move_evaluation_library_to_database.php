<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The "Libreria Standard" of the Schede di valutazione moves from config('gestionale.evaluation_library')
 * into evaluation_templates (library = true), so its sheets can be edited and new ones added.
 * The sheets shipped with the app keep their key in `library_key`. "Compilabile dal paziente"
 * becomes a column (it was a list of keys in the studio settings), and the questionnaires point
 * to the sheet by id instead of by key.
 */
return new class extends Migration
{
    /** The library as it was in config/gestionale.php: key => [name, updated on, file, patient fillable]. */
    private const LIBRARY = [
        'roland_morris' => ['Roland and Morris Disability Questionnaire', '2026-11-16', 'roland_morris.html', true],
        'aifi' => ['Scheda AIFI', '2026-11-16', 'aifi.html', false],
        'tis' => ['Trunk Impairment Scale (TIS)', '2026-11-12', null, false],
        'barthel' => ['Indice di Barthel', '2026-11-12', 'barthel.html', false],
        'motricity_index' => ['Motricity Index', '2026-11-12', null, false],
        'achilles' => ['Achilles tendon score', '2026-11-12', 'achilles.html', true],
        'uefi' => ['The Upper Extremity Functional Index', '2026-11-12', null, false],
    ];

    private const LOREM = '<h2>Lorem ipsum</h2><p>Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.</p>'
        .'<p>Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.</p>';

    public function up(): void
    {
        Schema::table('evaluation_templates', function (Blueprint $table) {
            $table->boolean('library')->default(false)->index()->after('is_default');
            $table->string('library_key', 64)->nullable()->unique()->after('library');
            $table->boolean('patient_fillable')->default(false)->after('library_key');
        });

        // "Compilabile dal paziente" as chosen in the studio settings, else the defaults.
        $setting = DB::table('studio_settings')->first();
        $data = $setting ? (json_decode((string) $setting->data, true) ?: []) : [];
        $fillable = is_array($data['patient_fillable_sheets'] ?? null)
            ? $data['patient_fillable_sheets']
            : array_keys(array_filter(self::LIBRARY, fn (array $sheet) => $sheet[3]));

        $ids = [];
        foreach (self::LIBRARY as $key => [$name, $updatedOn, $file, $default]) {
            $path = $file ? resource_path('evaluations/'.$file) : null;
            $ids[$key] = DB::table('evaluation_templates')->insertGetId([
                'name' => $name,
                'content' => $path && is_file($path) ? file_get_contents($path) : self::LOREM,
                'is_default' => false,
                'library' => true,
                'library_key' => $key,
                'patient_fillable' => in_array($key, $fillable, true),
                'created_at' => $updatedOn.' 00:00:00',
                'updated_at' => $updatedOn.' 00:00:00',
            ]);
        }

        if ($setting && array_key_exists('patient_fillable_sheets', $data)) {
            unset($data['patient_fillable_sheets']);
            DB::table('studio_settings')->where('id', $setting->id)->update(['data' => json_encode($data)]);
        }

        // The questionnaires: the sheet by id (a deleted sheet makes its link invalid).
        Schema::table('questionnaire_requests', function (Blueprint $table) {
            $table->foreignId('evaluation_template_id')->nullable()->after('patient_id')->constrained()->nullOnDelete();
        });
        foreach ($ids as $key => $id) {
            DB::table('questionnaire_requests')->where('sheet_key', $key)->update(['evaluation_template_id' => $id]);
        }
        Schema::table('questionnaire_requests', function (Blueprint $table) {
            $table->dropColumn('sheet_key');
        });
    }

    public function down(): void
    {
        Schema::table('questionnaire_requests', function (Blueprint $table) {
            $table->string('sheet_key')->default('')->after('patient_id');
        });
        foreach (DB::table('evaluation_templates')->whereNotNull('library_key')->pluck('library_key', 'id') as $id => $key) {
            DB::table('questionnaire_requests')->where('evaluation_template_id', $id)->update(['sheet_key' => $key]);
        }
        Schema::table('questionnaire_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('evaluation_template_id');
        });

        DB::table('evaluation_templates')->where('library', true)->delete();

        Schema::table('evaluation_templates', function (Blueprint $table) {
            $table->dropUnique(['library_key']);
            $table->dropIndex(['library']);
            $table->dropColumn(['library', 'library_key', 'patient_fillable']);
        });
    }
};
