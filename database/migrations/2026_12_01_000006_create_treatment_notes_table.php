<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Diario trattamenti" of the patient page: one entry per treatment, the text is encrypted. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatment_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number'); // "#1", "#2"... per patient
            $table->date('treated_on');
            $table->longText('body'); // encrypted HTML
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['patient_id', 'treated_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_notes');
    }
};
