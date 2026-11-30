<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sistema Tessera Sanitaria settings of each physiotherapist. The credentials
 * are needed in clear to call the TS web services, so they are encrypted
 * (reversible) with the APP_KEY, never hashed and never sent back to the browser.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ts_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('username');
            $table->text('password');
            $table->text('pincode');
            $table->string('owner_code', 20)->nullable();
            $table->string('expense_type', 2)->default('SP');
            $table->string('stamp_vat_nature', 5)->default('N2.2');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ts_settings');
    }
};
