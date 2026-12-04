<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The results of the Modified Ashworth Scale (q1-q5 upper limb, q6-q8 lower limb): one encrypted column per answer. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scale_mas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            foreach (range(1, 8) as $number) {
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
        Schema::dropIfExists('scale_mas');
    }
};
