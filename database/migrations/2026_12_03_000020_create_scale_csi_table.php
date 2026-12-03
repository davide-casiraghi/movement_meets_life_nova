<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The results of the CSI: one encrypted column per answer (part A q1-q25, part B b1-b10 with the year). */
return new class extends Migration
{
    private const COLUMNS = [
        'q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10', 'q11', 'q12', 'q13', 'q14', 'q15', 'q16', 'q17', 'q18', 'q19', 'q20', 'q21', 'q22', 'q23', 'q24', 'q25',
        'b1', 'b1_year', 'b2', 'b2_year', 'b3', 'b3_year', 'b4', 'b4_year', 'b5', 'b5_year', 'b6', 'b6_year', 'b7', 'b7_year', 'b8', 'b8_year', 'b9', 'b9_year', 'b10', 'b10_year',
    ];

    public function up(): void
    {
        Schema::create('scale_csi', function (Blueprint $table) {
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
        Schema::dropIfExists('scale_csi');
    }
};
