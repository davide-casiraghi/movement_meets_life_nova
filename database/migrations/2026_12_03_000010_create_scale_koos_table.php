<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The results of the KOOS: one encrypted column per answer (s1-s7, p1-p9, a1-a17, sp1-sp5, q1-q4). */
return new class extends Migration
{
    private const COLUMNS = [
        's1', 's2', 's3', 's4', 's5', 's6', 's7',
        'p1', 'p2', 'p3', 'p4', 'p5', 'p6', 'p7', 'p8', 'p9',
        'a1', 'a2', 'a3', 'a4', 'a5', 'a6', 'a7', 'a8', 'a9', 'a10', 'a11', 'a12', 'a13', 'a14', 'a15', 'a16', 'a17',
        'sp1', 'sp2', 'sp3', 'sp4', 'sp5',
        'q1', 'q2', 'q3', 'q4',
    ];

    public function up(): void
    {
        Schema::create('scale_koos', function (Blueprint $table) {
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
        Schema::dropIfExists('scale_koos');
    }
};
