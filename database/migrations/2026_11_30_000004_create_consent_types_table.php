<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Catalogo Consensi" of the Modulistica: the kinds of consent the practice
 * collects. The three "di sistema" are created here and cannot be deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consent_types', function (Blueprint $table) {
            $table->id();
            $table->string('key')->nullable()->unique(); // set on the system types
            $table->string('name');
            $table->string('description', 500)->nullable();
            $table->text('details')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();

        DB::table('consent_types')->insert([
            [
                'key' => 'privacy_notice',
                'name' => 'Informativa privacy',
                'description' => "Conferma di aver ricevuto e letto l'informativa sul trattamento dei dati personali",
                'details' => "Il paziente conferma di aver ricevuto e letto l'informativa relativa al trattamento dei dati personali.\n"
                    ."L'informativa spiega chi tratta i dati, per quali finalita, su quale base giuridica, per quanto tempo\n"
                    ."i dati possono essere conservati e quali diritti puo esercitare il paziente.\n\n"
                    ."Questa voce non rappresenta un consenso facoltativo alla cura, ma una presa visione necessaria\n"
                    .'per la corretta gestione del rapporto professionale.',
                'is_active' => true,
                'is_required' => true,
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'informed_consent',
                'name' => 'Consenso informato',
                'description' => 'Consenso alla prestazione sanitaria dopo adeguata informazione',
                'details' => "Il paziente dichiara di aver ricevuto informazioni chiare e comprensibili sulla prestazione sanitaria proposta,\n"
                    ."incluse finalita, benefici attesi, possibili rischi, eventuali alternative e conseguenze dell'eventuale rifiuto\n"
                    ."o interruzione del trattamento.\n\n"
                    ."Con questa voce il paziente esprime il proprio consenso informato alla prestazione proposta dal professionista.\n"
                    .'Il contenuto concreto del consenso deve essere contestualizzato alla specifica prestazione o al percorso di cura.',
                'is_active' => true,
                'is_required' => true,
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'marketing',
                'name' => 'Consenso Marketing',
                'description' => "Autorizzazione facoltativa all'invio di comunicazioni promozionali e informative commerciali",
                'details' => "Il paziente puo scegliere liberamente se autorizzare o meno l'invio di comunicazioni promozionali o commerciali,\n"
                    ."come newsletter, offerte, aggiornamenti sui servizi o altre iniziative informative non necessarie alla cura.\n\n"
                    ."Il mancato consenso non incide sulla possibilita di ricevere prestazioni professionali.\n"
                    .'Il consenso, se prestato, puo essere revocato in qualsiasi momento.',
                'is_active' => true,
                'is_required' => false,
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_types');
    }
};
