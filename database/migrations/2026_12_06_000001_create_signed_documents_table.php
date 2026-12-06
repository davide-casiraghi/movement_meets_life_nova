<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Documents of the Modulistica signed by a patient (or a legal representative) with a
 * simple electronic signature (FES), see App\Models\SignedDocument. The consents given in
 * a signed document point to it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signed_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            // "patient" or "rep:<id>"; the name (encrypted) as it was when signing.
            $table->string('signer', 30);
            $table->text('signer_name');
            $table->json('forms');
            $table->json('consents')->nullable();
            // The signed PDF, encrypted on the private disk.
            $table->string('pdf_path')->unique();
            $table->unsignedInteger('pdf_size');
            // SHA-256 of the text signed and of the PDF.
            $table->char('content_hash', 64);
            $table->char('pdf_hash', 64);
            $table->dateTime('signed_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['patient_id', 'signed_at']);
        });

        Schema::table('patient_consents', function (Blueprint $table) {
            $table->foreignId('signed_document_id')->nullable()->after('consent_type_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('patient_consents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('signed_document_id');
        });

        Schema::dropIfExists('signed_documents');
    }
};
