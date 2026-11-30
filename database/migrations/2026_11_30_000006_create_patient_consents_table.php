<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The consents of each patient (scheda paziente > Consensi): one row per
 * patient and type of the "Catalogo Consensi", with when it was given,
 * revoked and when it expires.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('consent_type_id')->constrained()->cascadeOnDelete();
            $table->dateTime('granted_at')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->date('expires_on')->nullable();
            $table->timestamps();

            $table->unique(['patient_id', 'consent_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_consents');
    }
};
