<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * The "Sedute" section is no longer used. Its table is dropped only when it holds
 * no session at all (trashed ones included): clinical records are never deleted
 * by a deploy. Otherwise it is kept as it is and a warning is logged.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('treatment_sessions')) {
            return;
        }

        $sessions = DB::table('treatment_sessions')->count();

        if ($sessions > 0) {
            Log::warning("treatment_sessions not dropped: it still holds {$sessions} sessions.");

            return;
        }

        Schema::drop('treatment_sessions');
    }

    public function down(): void
    {
        // The table can be recreated by rolling back further (2026_11_26_000003).
    }
};
