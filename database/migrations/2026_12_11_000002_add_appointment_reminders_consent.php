<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Promemoria appuntamenti" in the Catalogo Consensi: chosen by the patient when signing
 * (Acconsento / Non acconsento); the automatic reminders go only to who gave it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('consent_types')->where('key', 'appointment_reminders')->exists()) {
            return;
        }

        DB::table('consent_types')->insert([
            'key' => 'appointment_reminders',
            'name' => 'Promemoria appuntamenti',
            'description' => 'Ricevere promemoria degli appuntamenti via e-mail o WhatsApp, con solo data, ora e luogo',
            'details' => "Il paziente può scegliere liberamente se ricevere, ai propri recapiti (e-mail e numero di cellulare, anche tramite WhatsApp),\n"
                ."promemoria degli appuntamenti. I promemoria contengono esclusivamente data, ora e luogo dell'appuntamento,\n"
                ."nessuna informazione sulla terapia, e sono inviati solo al paziente.\n\n"
                ."Il mancato consenso non incide sulla possibilità di ricevere prestazioni professionali.\n"
                .'Il consenso, se prestato, può essere revocato in qualsiasi momento.',
            'is_active' => true,
            'is_required' => false,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $id = DB::table('consent_types')->where('key', 'appointment_reminders')->value('id');
        if ($id && ! DB::table('patient_consents')->where('consent_type_id', $id)->exists()) {
            DB::table('consent_types')->where('id', $id)->delete();
        }
    }
};
