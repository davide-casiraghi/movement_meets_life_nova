<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Attiva reminder automatici un giorno prima" (patient page, Appuntamenti): the patient gets an
 * email about a day before each appointment (gestionale:send-appointment-reminders).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->boolean('auto_reminders')->default(false)->after('contact_preference');
        });

        Schema::table('appointments', function (Blueprint $table) {
            // When its reminder went out (emptied when the appointment is moved).
            $table->dateTime('reminder_sent_at')->nullable()->after('ends_at');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn('reminder_sent_at'));
        Schema::table('patients', fn (Blueprint $table) => $table->dropColumn('auto_reminders'));
    }
};
