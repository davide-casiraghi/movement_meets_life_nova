<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The results of the score of the piriformis muscle syndrome (q1-q12): one encrypted column per answer. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scale_pms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            foreach (range(1, 12) as $number) {
                $table->text('q'.$number)->nullable();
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
        Schema::dropIfExists('scale_pms');
    }
};
