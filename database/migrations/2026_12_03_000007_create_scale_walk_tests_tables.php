<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The results of the 10 Meter Walk Test and of the 6 Minute Walk Test: one encrypted column per measure. */
return new class extends Migration
{
    private const TABLES = [
        'scale_walk_10m' => ['aid', 'comfortable_1', 'comfortable_2', 'comfortable_3', 'fast_1', 'fast_2', 'fast_3'],
        'scale_walk_6min' => ['hr_before', 'spo2_before', 'dyspnea_before', 'fatigue_before', 'oxygen', 'aid', 'stops', 'stop_reason', 'distance', 'hr_after', 'spo2_after', 'spo2_lowest', 'dyspnea_after', 'fatigue_after'],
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
