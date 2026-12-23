<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Esporta documenti contabili" of Contabilità: the requests and their file (encrypted, kept for some days). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('documents', 10); // active | passive
            $table->string('format', 5); // pdf | csv | xml
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 10)->default('pending'); // pending | ready | empty | failed
            $table->unsignedInteger('document_count')->default(0);
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_exports');
    }
};
