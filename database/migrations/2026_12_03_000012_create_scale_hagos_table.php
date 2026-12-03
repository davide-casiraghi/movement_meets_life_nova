<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The results of the HAGOS: one encrypted column per answer (s1-s7, d1-d10, f1-f5, sp1-sp8, af1-af2, q1-q5). */
return new class extends Migration
{
    private const COLUMNS = [
        's1', 's2', 's3', 's4', 's5', 's6', 's7',
        'd1', 'd2', 'd3', 'd4', 'd5', 'd6', 'd7', 'd8', 'd9', 'd10',
        'f1', 'f2', 'f3', 'f4', 'f5',
        'sp1', 'sp2', 'sp3', 'sp4', 'sp5', 'sp6', 'sp7', 'sp8',
        'af1', 'af2',
        'q1', 'q2', 'q3', 'q4', 'q5',
    ];

    public function up(): void
    {
        Schema::create('scale_hagos', function (Blueprint $table) {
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
        Schema::dropIfExists('scale_hagos');
    }
};
