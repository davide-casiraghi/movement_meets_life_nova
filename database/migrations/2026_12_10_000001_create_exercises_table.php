<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Esercizi: exercise sheets written in the editor, classified by Categoria > Sottocategoria > Ambito. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('category', 100);
            $table->string('subcategory', 100);
            $table->string('area', 100)->nullable();
            $table->longText('content')->nullable();
            $table->timestamps();

            $table->index(['category', 'subcategory', 'area']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
