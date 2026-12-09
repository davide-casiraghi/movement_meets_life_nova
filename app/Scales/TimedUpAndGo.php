<?php

namespace App\Scales;

use App\Models\Scales\TimedUpAndGoResult;

/**
 * Timed Up and Go (Podsiadlo D, Richardson S, J Am Geriatr Soc 1991): the time to stand up from
 * a chair, walk 3 m, turn, walk back and sit down. Up to three timed trials; the result is their
 * mean, interpreted with the fall-risk cut-off of Shumway-Cook et al. 2000 (community-dwelling
 * older adults). Instructions written for the gestionale from the standard protocol.
 */
class TimedUpAndGo extends Scale
{
    public static function key(): string
    {
        return 'tug';
    }

    public static function name(): string
    {
        return 'Timed Up and Go (TUG)';
    }

    public static function category(): string
    {
        return 'Equilibrio e cadute';
    }

    public static function subcategory(): string
    {
        return 'Equilibrio';
    }

    public static function assesses(): string
    {
        return 'Mobilità funzionale, equilibrio dinamico e rischio di caduta';
    }

    public static function population(): string
    {
        return 'Anziani, pazienti a rischio di caduta, patologie neurologiche (ictus, Parkinson) e ortopediche dell’arto inferiore';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Test di performance: si cronometra il tempo che il paziente impiega ad alzarsi da una sedia, camminare per 3 metri, girarsi, tornare indietro e sedersi di nuovo. In pochi minuti riassume alzarsi, cammino, cambio di direzione e sedersi, cioè la mobilità funzionale di tutti i giorni.'
            ."\n\n".'Risultato: tempo in secondi, più basso è meglio. Negli anziani che vivono a domicilio un tempo di 13,5 secondi o più indica un rischio di caduta aumentato (Shumway-Cook et al. 2000). Secondo gli autori originali, gli anziani sani impiegano 10 secondi o meno; sotto i 20 secondi il paziente è in genere indipendente nella mobilità di base, da 30 secondi in su dipendente in molte attività.'
            ."\n\n".'Originale: Podsiadlo e Richardson, J Am Geriatr Soc 1991.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return TimedUpAndGoResult::class;
    }

    public static function instructions(): ?string
    {
        return 'Sedia con braccioli (seduta alta circa 46 cm) appoggiata al muro; una linea a terra a 3 m dalla sedia. Il paziente indossa le calzature abituali e usa il suo ausilio abituale, se ne ha uno, senza aiuto fisico da parte di altri; parte seduto con la schiena appoggiata allo schienale e le braccia sui braccioli.'
            ."\n\n".'Istruzione al paziente: “Al via si alzi, cammini fino alla linea alla sua velocità abituale e in sicurezza, si giri, torni alla sedia e si sieda di nuovo.”'
            ."\n\n".'Il cronometro parte al “via” e si ferma quando il paziente è di nuovo seduto con la schiena appoggiata. Prima si fa una prova senza cronometro, per far capire il compito; poi fino a 3 prove cronometrate: si usa la media dei tempi.';
    }

    public static function questions(): array
    {
        return [
            self::text('aid', 'Ausilio o assistenza (es. bastone, deambulatore; nessuno)'),
            self::measure('trial_1', 'Prova 1', 's', 1, 300, 2, 'Prove cronometrate'),
            self::measure('trial_2', 'Prova 2', 's', 1, 300, 2),
            self::measure('trial_3', 'Prova 3', 's', 1, 300, 2),
        ];
    }

    public static function results(): array
    {
        return [
            'time' => ['label' => 'Tempo medio', 'unit' => 's', 'op' => 'mean', 'items' => ['trial_1', 'trial_2', 'trial_3'], 'decimals' => 2, 'main' => true],
        ];
    }

    public static function resultsNote(): ?string
    {
        return 'Tempo medio delle prove cronometrate: più basso è meglio.';
    }

    public static function interpretations(): array
    {
        return [
            // Podsiadlo e Richardson 1991: the healthy elderly and the three groups of the patients (Tables 1-2).
            ['min' => 0, 'max' => 10, 'group' => 'mobility', 'label' => '10 s o meno: mobilità normale',
                'text' => 'Tempo degli anziani sani: i volontari di 70-84 anni hanno completato il test in 10 secondi o meno (media 8,5 s; Podsiadlo e Richardson 1991).'],
            ['min' => 10.01, 'max' => 19.99, 'group' => 'mobility', 'label' => 'Meno di 20 s: mobilità autonoma',
                'text' => 'Pazienti in genere autonomi nei trasferimenti (sedia, WC), con cammino senza ausili o con il bastone e velocità di almeno 0,5 m/s; la maggior parte sale le scale ed esce di casa da sola.'],
            ['min' => 20, 'max' => 29.99, 'group' => 'mobility', 'label' => 'Da 20 a 29 s: zona grigia',
                'text' => 'Equilibrio, velocità del cammino e autonomia molto variabili: serve una valutazione più approfondita.'],
            ['min' => 30, 'max' => 999, 'group' => 'mobility', 'label' => '30 s o più: mobilità dipendente',
                'text' => 'Spesso serve aiuto nei trasferimenti, per le scale e per uscire di casa; velocità del cammino di solito di 0,5 m/s o meno.'],
            // Shumway-Cook et al. 2000: the risk of falls.
            ['min' => 0, 'max' => 13.49, 'group' => 'falls', 'label' => 'Rischio di caduta: meno di 13,5 s', 'text' => 'Rischio di caduta non aumentato (Shumway-Cook et al. 2000, anziani a domicilio).'],
            ['min' => 13.5, 'max' => 999, 'group' => 'falls', 'label' => 'Rischio di caduta: 13,5 s o più', 'text' => 'Rischio di caduta aumentato.'],
        ];
    }

    public static function therapistNote(): ?string
    {
        return 'Il protocollo e le istruzioni sono scritti da Claude (l’assistente AI del gestionale) dalla procedura dell’articolo originale (Podsiadlo e Richardson 1991), non presi da un modulo ufficiale. Nell’originale si cronometra una sola prova, dopo una prova di familiarizzazione; qui si possono registrare fino a 3 prove e si usa la media.'
            ."\n\n".'Le fasce di 20 e 30 secondi sono state scelte dagli autori in modo arbitrario, su 60 anziani fragili di un day hospital geriatrico: descrivono il livello di mobilità, non sono cut-off validati. Il cut-off di 13,5 s vale per gli anziani a domicilio: in altre popolazioni (per esempio Parkinson, ictus) i valori di riferimento sono diversi.';
    }

    public static function scoreReading(): ?string
    {
        return 'Più basso è meglio. Nello studio originale, nei pazienti stabili il tempo misurato da operatori diversi o a distanza di giorni o settimane variava quasi sempre di 5 secondi o meno (Podsiadlo e Richardson 1991): una variazione più grande indica probabilmente un cambiamento reale. Una minima variazione clinicamente rilevante (MCID) non è stabilita. Il test distingue poco nei pazienti molto autonomi (meno di 10 s) e in quelli che non riescono a farlo da soli.';
    }
}
