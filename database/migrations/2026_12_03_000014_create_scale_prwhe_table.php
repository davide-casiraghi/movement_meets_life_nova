<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The results of the PRWHE: one encrypted column per answer (q1-q15, importance, aesthetics, comments). */
return new class extends Migration
{
    private const COLUMNS = [
        'q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10', 'q11', 'q12', 'q13', 'q14', 'q15',
        'importance', 'aesthetics', 'comments',
    ];

    public function up(): void
    {
        Schema::create('scale_prwhe', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            foreach (self::COLUMNS as $column) {
                $table->text($column)->nullable();
            }
            $table->text('notes')->nullable();
            $table->string('filled_by', 16)->default('therapist');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scale_prwhe');
    }
};
