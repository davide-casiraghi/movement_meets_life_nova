<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Clienti › Anagrafica RSA": the facilities where the physiotherapist works by the hour, invoiced monthly. No health data. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rsa_facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('vat_number', 20)->nullable();
            $table->string('fiscal_code', 20)->nullable();
            $table->string('address')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 5)->nullable();
            $table->string('country', 2)->default('IT');
            $table->string('client_type', 25)->default('private'); // private | public_administration
            $table->string('recipient_code', 7)->nullable();
            $table->string('pec')->nullable();
            $table->string('cig', 15)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->decimal('hourly_rate', 8, 2);
            $table->decimal('full_day_hours', 4, 2)->nullable();
            $table->decimal('half_day_hours', 4, 2)->nullable();
            $table->string('invoice_description', 500)->nullable();
            $table->boolean('inps_contribution')->default(false);
            $table->string('color', 7)->default('#0d9488');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsa_facilities');
    }
};
