<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The evaluations made from the old HTML sheets of Roland and Morris and Achilles tendon
 * score: the scales are now written in code (app/Scales) with their own tables, so they go.
 * Their entries in the Registro accessi stay as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('patient_evaluations')->whereIn('source', ['lib:roland_morris', 'lib:achilles'])->delete();
    }

    public function down(): void
    {
        // Deleted for good.
    }
};
