<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Giornate RSA: the lunch break (minutes, not paid) of a day, and the usual one of each RSA. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rsa_days', function (Blueprint $table) {
            $table->unsignedSmallInteger('break_minutes')->default(0)->after('ends_at');
        });
        Schema::table('rsa_facilities', function (Blueprint $table) {
            $table->unsignedSmallInteger('default_break_minutes')->default(0)->after('half_day_hours');
        });
    }

    public function down(): void
    {
        Schema::table('rsa_days', fn (Blueprint $table) => $table->dropColumn('break_minutes'));
        Schema::table('rsa_facilities', fn (Blueprint $table) => $table->dropColumn('default_break_minutes'));
    }
};
