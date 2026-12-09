<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etichette: one list for the whole practice, for the patients or the events of the calendar
 * (App\Models\Label), and the labels of each patient.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('labels', function (Blueprint $table) {
            $table->id();
            // Encrypted: given to a patient a label can be health data (e.g. a diagnosis).
            $table->text('name');
            // "patient" or "calendar"
            $table->string('type', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('label_patient', function (Blueprint $table) {
            $table->foreignId('label_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['label_id', 'patient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('label_patient');
        Schema::dropIfExists('labels');
    }
};
