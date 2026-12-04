<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The results of the Timed Up and Go (aid, trial_1-trial_3): one encrypted column per measure. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scale_tug', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            foreach (['aid', 'trial_1', 'trial_2', 'trial_3'] as $column) {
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
        Schema::dropIfExists('scale_tug');
    }
};
