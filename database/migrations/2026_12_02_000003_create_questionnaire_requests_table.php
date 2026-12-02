<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * "Invia questionario": the link sent to a patient to fill in a sheet of the Libreria standard
 * without logging in. Only the hash of the token is stored; the link works until it expires,
 * is used, or the date of birth is mistyped too many times.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questionnaire_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('sheet_key');
            $table->string('channel', 16);
            $table->string('token_hash', 64)->nullable()->unique();
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('patient_evaluation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questionnaire_requests');
    }
};
