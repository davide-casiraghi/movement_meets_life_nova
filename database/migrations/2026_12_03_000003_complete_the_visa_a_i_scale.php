<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Valutazione Tendinopatia Achillea (VISA-A-I) as in the official Italian version:
 * "Lato affetto", questions 8, 9 and 10 and the free comments of the patient. Question 7
 * is worth 0, 2, 3.5 or 5 points (it was 0, 4, 7 or 10): the answers saved are converted.
 */
return new class extends Migration
{
    private const Q7 = ['4' => '2', '7' => '3.5', '10' => '5'];

    public function up(): void
    {
        Schema::table('scale_achilles_tendon', function (Blueprint $table) {
            $table->text('side')->nullable()->after('patient_id');
            $table->text('q8')->nullable()->after('q7');
            $table->text('q9')->nullable()->after('q8');
            $table->text('q10')->nullable()->after('q9');
            $table->text('comments')->nullable()->after('q10');
        });

        DB::table('scale_achilles_tendon')->whereNotNull('q7')->orderBy('id')->each(function (object $row) {
            $value = Crypt::decryptString($row->q7);
            if (isset(self::Q7[$value])) {
                DB::table('scale_achilles_tendon')->where('id', $row->id)->update(['q7' => Crypt::encryptString(self::Q7[$value])]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('scale_achilles_tendon', function (Blueprint $table) {
            $table->dropColumn(['side', 'q8', 'q9', 'q10', 'comments']);
        });
    }
};
