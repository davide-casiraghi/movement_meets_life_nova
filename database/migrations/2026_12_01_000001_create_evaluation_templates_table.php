<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Le mie schede" of the Schede di valutazione: the evaluation sheets written
 * in the editor (sanitized HTML). They hold no patient data. The practice's
 * usual sheets are created here, with placeholder text for now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->longText('content')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        $date = '2024-02-06 10:00:00';
        $content = '<h2>Lorem ipsum</h2><p>Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.</p>'
            .'<p>Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.</p>';

        DB::table('evaluation_templates')->insert(collect([
            'Esame dei bisogni del paziente',
            'Valutazione di Spalla',
            'Valutazione tunnel carpale',
            'Valutazione di Lombosciatalgia ed ernia al disco',
            'Valutazione Anca',
            'Trattamento effettuato',
            'Valutazione Incontinenza',
            'Valutazione post amputazione',
        ])->map(fn (string $name, int $i) => [
            'name' => $name,
            'content' => $content,
            'is_default' => $i === 0,
            'created_at' => $date,
            'updated_at' => $date,
        ])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_templates');
    }
};
