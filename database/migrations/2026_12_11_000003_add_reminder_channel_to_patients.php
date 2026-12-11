<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Channel of the automatic reminders of the patient: email or whatsapp (WhatsApp Business Platform API). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('reminder_channel', 10)->default('email')->after('auto_reminders');
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn('reminder_channel');
        });
    }
};
