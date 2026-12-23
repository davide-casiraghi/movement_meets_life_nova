<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Nota di credito": the invoice it refers to (number and date, as written on the invoice). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('reference_number', 30)->nullable()->after('due_on');
            $table->date('reference_date')->nullable()->after('reference_number');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['reference_number', 'reference_date']);
        });
    }
};
