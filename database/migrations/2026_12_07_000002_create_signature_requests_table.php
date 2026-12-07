<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Firma a distanza": documents of the Modulistica sent to be signed through a personal link
 * (by email or WhatsApp), see App\Models\SignatureRequest.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signature_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            // "patient" or "rep:<id>"
            $table->string('signer', 30);
            $table->json('forms');
            $table->string('channel', 10);
            // Where the link was sent (encrypted): the email address or the mobile number.
            $table->text('recipient');
            // The link is the only key: only its hash is stored.
            $table->char('token_hash', 64)->unique();
            $table->dateTime('expires_at');
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('signed_document_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signature_requests');
    }
};
