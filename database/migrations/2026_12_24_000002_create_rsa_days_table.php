<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Giornate RSA": the days worked at an RSA (hours only, no patients), and the invoice that billed them. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rsa_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rsa_facility_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->string('duration', 10)->default('hours'); // hours | full_day | half_day
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->decimal('hours', 5, 2);
            $table->string('note', 500)->nullable();
            // Billed by this invoice; deleting the invoice makes the day to bill again.
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['rsa_facility_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsa_days');
    }
};
