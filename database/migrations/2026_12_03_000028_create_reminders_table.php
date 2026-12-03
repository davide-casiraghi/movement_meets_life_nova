<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Personal reminders of the users of the panel (Reminders page): title and description encrypted. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('title');
            $table->text('description')->nullable();
            $table->dateTime('remind_at');
            $table->json('channels');
            $table->string('repeat', 8)->default('never');
            $table->timestamp('done_at')->nullable();
            $table->timestamp('next_notification_at')->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'remind_at']);
            $table->index(['done_at', 'next_notification_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
