<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The results of the Neck Disability Index, the QuickDASH and the TSK: one encrypted column per answer. */
return new class extends Migration
{
    private const TABLES = [
        'scale_ndi' => ['q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10', 'comments'],
        'scale_quickdash' => ['q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10', 'q11', 'work_activity', 'q12', 'q13', 'q14', 'q15', 'sport_activity', 'q16', 'q17', 'q18', 'q19'],
        'scale_tsk' => ['q1', 'q2', 'q3', 'q5', 'q6', 'q7', 'q9', 'q10', 'q11', 'q13', 'q14', 'q15', 'q17'],
    ];

    public function up(): void
    {
        foreach (self::TABLES as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($columns) {
                $table->id();
                $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
                foreach ($columns as $column) {
                    $table->text($column)->nullable();
                }
                $table->text('notes')->nullable();
                $table->string('filled_by', 16)->default('therapist');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::TABLES) as $name) {
            Schema::dropIfExists($name);
        }
    }
};
