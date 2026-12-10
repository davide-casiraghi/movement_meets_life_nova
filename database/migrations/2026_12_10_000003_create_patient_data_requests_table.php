<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Chiedi i dati al paziente": a personal link (by email or WhatsApp) to a form where the patient
 * fills in the data for the invoices (codice fiscale and address). See App\Models\PatientDataRequest.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_data_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 10);
            // The link is the only key: only its hash is stored (null once used).
            $table->char('token_hash', 64)->nullable()->unique();
            $table->dateTime('expires_at');
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_data_requests');
    }
};
