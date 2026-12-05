<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Contabilità > Fatture Passive": the invoices of the suppliers, with their PDF and, when imported
 * from the SdI, the original XML (FatturaPA); the files are encrypted on the disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('supplier', 150);
            // Partita IVA (or codice fiscale) of the supplier, from the XML: with the number, finds duplicates.
            $table->string('supplier_vat', 30)->nullable();
            $table->string('number', 50)->nullable();
            $table->date('issued_on');
            $table->string('category', 30);
            $table->decimal('amount', 10, 2);
            $table->text('notes')->nullable();
            $table->string('file_path')->unique();
            $table->string('file_name', 200);
            $table->unsignedInteger('file_size');
            $table->string('xml_path')->nullable()->unique();
            $table->string('xml_name', 200)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('issued_on');
            $table->index(['supplier_vat', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_invoices');
    }
};
