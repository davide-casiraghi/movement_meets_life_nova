<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Ragionamento clinico" of a treatment (Diario trattamenti): three texts, encrypted. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treatment_notes', function (Blueprint $table) {
            $table->text('reasoning_hypothesis')->nullable()->after('body'); // Ipotesi attuale
            $table->text('reasoning_response')->nullable()->after('reasoning_hypothesis'); // Risposta al trattamento
            $table->text('reasoning_next')->nullable()->after('reasoning_response'); // Prossima seduta
        });
    }

    public function down(): void
    {
        Schema::table('treatment_notes', function (Blueprint $table) {
            $table->dropColumn(['reasoning_hypothesis', 'reasoning_response', 'reasoning_next']);
        });
    }
};
