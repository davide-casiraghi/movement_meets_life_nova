<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Pacchetti" of the patient page: sessions agreed with a patient, per treatment.
 * An appointment can count as one of the sessions of a package (package_item_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->timestamps();
        });

        Schema::create('session_package_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_name'); // as it was in the price list when the package was made
            $table->unsignedSmallInteger('sessions');
            $table->decimal('unit_price', 10, 2);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('session_package_item_id')->nullable()->after('service_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('session_package_item_id');
        });
        Schema::dropIfExists('session_package_items');
        Schema::dropIfExists('session_packages');
    }
};
