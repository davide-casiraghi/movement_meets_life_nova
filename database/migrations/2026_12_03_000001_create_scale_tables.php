<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The "Scale di valutazione" are written in code (app/Scales): each has its own table of
 * results, one encrypted column per answer (q1, q2, ...) and the observations of the
 * physiotherapist. The scales copied into evaluation_templates (library = true) go away,
 * the questionnaires point to the scale by key, and "Compilabile dal paziente" moves back
 * to the studio settings.
 */
return new class extends Migration
{
    /** Table => number of questions. */
    private const TABLES = [
        'scale_roland_morris' => 24,
        'scale_achilles_tendon' => 7,
    ];

    public function up(): void
    {
        foreach (self::TABLES as $name => $questions) {
            Schema::create($name, function (Blueprint $table) use ($questions) {
                $table->id();
                $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
                foreach (range(1, $questions) as $number) {
                    $table->text('q'.$number)->nullable();
                }
                $table->text('notes')->nullable();
                $table->string('filled_by', 16)->default('therapist');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // The questionnaires: the scale by key, the result by id (in the table of the scale).
        Schema::table('questionnaire_requests', function (Blueprint $table) {
            $table->string('scale_key', 64)->nullable()->after('patient_id');
            $table->unsignedBigInteger('result_id')->nullable()->after('completed_at');
        });
        $keys = DB::table('evaluation_templates')->whereNotNull('library_key')->pluck('library_key', 'id');
        foreach ($keys as $id => $key) {
            DB::table('questionnaire_requests')->where('evaluation_template_id', $id)->update(['scale_key' => $key]);
        }
        Schema::table('questionnaire_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('evaluation_template_id');
            $table->dropConstrainedForeignId('patient_evaluation_id');
        });

        // "Compilabile dal paziente" as chosen in the table of the library (in saved settings
        // only: without them the default of each scale applies).
        $setting = DB::table('studio_settings')->first();
        if ($setting && DB::table('evaluation_templates')->where('library', true)->exists()) {
            $data = json_decode((string) $setting->data, true) ?: [];
            // key => true/false, as chosen for each scale.
            $data['patient_fillable_scales'] = DB::table('evaluation_templates')->where('library', true)->whereIn('library_key', ['roland_morris', 'achilles'])
                ->pluck('patient_fillable', 'library_key')->map(fn ($fillable) => (bool) $fillable)->all();
            DB::table('studio_settings')->where('id', $setting->id)->update(['data' => json_encode($data)]);
        }

        DB::table('evaluation_templates')->where('library', true)->delete();
        Schema::table('evaluation_templates', function (Blueprint $table) {
            $table->dropUnique(['library_key']);
            $table->dropIndex(['library']);
            $table->dropColumn(['library', 'library_key', 'patient_fillable']);
        });
    }

    public function down(): void
    {
        Schema::table('evaluation_templates', function (Blueprint $table) {
            $table->boolean('library')->default(false)->index()->after('is_default');
            $table->string('library_key', 64)->nullable()->unique()->after('library');
            $table->boolean('patient_fillable')->default(false)->after('library_key');
        });

        Schema::table('questionnaire_requests', function (Blueprint $table) {
            $table->foreignId('evaluation_template_id')->nullable()->after('patient_id')->constrained()->nullOnDelete();
            $table->foreignId('patient_evaluation_id')->nullable()->after('completed_at')->constrained()->nullOnDelete();
            $table->dropColumn(['scale_key', 'result_id']);
        });

        foreach (array_keys(self::TABLES) as $name) {
            Schema::dropIfExists($name);
        }
    }
};
