<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * People of the practice (Impostazioni > Collaboratori): the owner and the
 * invited collaborators, with their role, profile, colour and working hours.
 * The owner keeps the "Fisioterapista" role; the others get access from here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gestionale_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('mobile', 30)->nullable();
            $table->string('color', 7)->default('#4CAF50');
            $table->json('working_hours')->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('new_account')->default(false);
            $table->string('invite_token_hash', 64)->nullable()->unique();
            $table->timestamp('invite_expires_at')->nullable();
            $table->timestamp('invited_at')->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gestionale_members');
    }
};
