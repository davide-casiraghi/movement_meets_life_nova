<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Elimina dati paziente" (GDPR erasure) deletes the patient for good, but the invoices must be
 * kept for 10 years: they stay, with the customer data copied when they were issued, and lose
 * the link to the patient.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['patient_id']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('patient_id')->nullable()->change();
            $table->foreign('patient_id')->references('id')->on('patients')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['patient_id']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('patient_id')->nullable(false)->change();
            $table->foreign('patient_id')->references('id')->on('patients')->restrictOnDelete();
        });
    }
};
