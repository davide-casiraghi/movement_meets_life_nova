<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The labels (type "calendar") of the events of the Calendario, used by its filters. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_label', function (Blueprint $table) {
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('label_id')->constrained()->cascadeOnDelete();
            $table->primary(['appointment_id', 'label_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_label');
    }
};
