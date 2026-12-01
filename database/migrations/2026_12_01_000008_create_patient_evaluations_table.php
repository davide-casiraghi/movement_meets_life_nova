<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Valutazioni" of the patient page: a sheet filled in for a patient; the content is encrypted. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('source', 80)->nullable(); // the sheet it started from: "tpl:3", "lib:barthel" or null (blank)
            $table->longText('content'); // encrypted HTML
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['patient_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_evaluations');
    }
};
