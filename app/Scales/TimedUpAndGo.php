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
            ."\n\n".'Risultato: tempo in secondi, più basso è meglio. Negli anziani che vivono a domicilio un tempo di 13,5 secondi o più indica un rischio di caduta aumentato (Shumway-Cook et al. 2000). Secondo gli autori originali, sotto i 20 secondi il paziente è in genere indipendente nella mobilità di base, sopra i 30 secondi dipendente in molte attività.'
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
        return 'Sedia con braccioli (seduta alta circa 46 cm) appoggiata al muro; una linea a terra a 3 m dalla sedia. Il paziente indossa le calzature abituali e usa il suo ausilio abituale, se ne ha uno; parte seduto con la schiena appoggiata allo schienale e le braccia sui braccioli.'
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
            ['min' => 0, 'max' => 13.49, 'label' => 'Meno di 13,5 s', 'text' => 'Rischio di caduta non aumentato (Shumway-Cook et al. 2000, anziani a domicilio).'],
            ['min' => 13.5, 'max' => 999, 'label' => '13,5 s o più', 'text' => 'Rischio di caduta aumentato.'],
        ];
    }

    public static function therapistNote(): ?string
    {
        return 'Il protocollo e le istruzioni sono scritti da Claude (l’assistente AI del gestionale) dalla procedura standard del test, non presi da un modulo ufficiale. Il cut-off di 13,5 s vale per gli anziani a domicilio: in altre popolazioni (per esempio Parkinson, ictus) i valori di riferimento sono diversi.';
    }

    public static function scoreReading(): ?string
    {
        return 'Più basso è meglio. Confronta il tempo con le valutazioni precedenti: il cut-off di rischio di caduta cambia secondo la popolazione (vedi la nota per il terapista).';
    }
}
