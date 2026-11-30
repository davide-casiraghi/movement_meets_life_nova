<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Practice expenses ("Contabilità > Spese"). The amount includes VAT. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30);
            $table->string('description');
            $table->date('spent_on');
            $table->decimal('amount', 10, 2);
            $table->unsignedTinyInteger('vat_rate');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('spent_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
