<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Giornate RSA: a day to bill with the days of the following month. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rsa_days', function (Blueprint $table) {
            $table->boolean('bill_next_month')->default(false)->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('rsa_days', fn (Blueprint $table) => $table->dropColumn('bill_next_month'));
    }
};
