<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The results of the KJOC: one encrypted column per answer (the history of the arm, q1-q10). */
return new class extends Migration
{
    private const COLUMNS = [
        'dominant', 'sport', 'role', 'years', 'injured', 'playing', 'missed', 'diagnosed', 'diagnosis', 'treated', 'treatment',
        'level', 'highest_level', 'current_level', 'level_injury', 'status',
        'q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10',
    ];

    public function up(): void
    {
        Schema::create('scale_kjoc', function (Blueprint $table) {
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
        Schema::dropIfExists('scale_kjoc');
    }
};
