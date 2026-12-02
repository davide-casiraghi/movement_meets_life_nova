<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Where an appointment comes from: null when created in the calendar, "online_booking"
 * from the public "Prenota un trattamento - New" page (Prenotazioni online lists them).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('source', 32)->nullable()->after('user_id')->index();
        });

        // Bookings made before this column: their (encrypted) notes start with "Prenotato online.".
        DB::table('appointments')->whereNotNull('notes')->orderBy('id')->select(['id', 'notes'])
            ->each(function (object $row) {
                try {
                    $notes = Crypt::decryptString($row->notes);
                } catch (\Throwable) {
                    return;
                }

                if (str_starts_with($notes, 'Prenotato online.')) {
                    DB::table('appointments')->where('id', $row->id)->update(['source' => 'online_booking']);
                }
            });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex(['source']);
            $table->dropColumn('source');
        });
    }
};
