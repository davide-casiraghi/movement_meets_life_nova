<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The results of the UPDRS (q1-q42, Hoehn and Yahr stage, Schwab and England): one encrypted column per answer. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scale_updrs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            foreach (range(1, 42) as $number) {
                $table->text('q'.$number)->nullable();
            }
            $table->text('hoehn_yahr')->nullable();
            $table->text('schwab_england')->nullable();
            $table->text('notes')->nullable();
            $table->string('filled_by', 16)->default('therapist');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scale_updrs');
    }
};
