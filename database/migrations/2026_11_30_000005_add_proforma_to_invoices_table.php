<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Proforma: kept in the invoices table (same lines, taxation and totals) with
 * kind = "proforma" and their own numbering. "accepted" is the "Stato documento"
 * of a proforma, "sent_at" when it was last sent by email.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('kind', 10)->default('invoice')->after('patient_id');
            $table->boolean('accepted')->default(false)->after('due_on');
            $table->timestamp('sent_at')->nullable()->after('accepted');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['year', 'number']);
            $table->unique(['kind', 'year', 'number']);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['kind', 'year', 'number']);
            $table->unique(['year', 'number']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['kind', 'accepted', 'sent_at']);
        });
    }
};
