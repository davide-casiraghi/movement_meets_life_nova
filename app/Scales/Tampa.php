<?php

namespace App\Scales;

use App\Models\Scales\TampaResult;

/**
 * Tampa Scale of Kinesiophobia (TSK), Italian version of 13 statements (the numbers of the
 * original 17 kept). Answers from 1 (completo disaccordo) to 4 (completo accordo); total from
 * 13 to 52, with the subscales TSK 1 (1, 2, 10, 14, 15, 17) and TSK 2 (3, 5, 6, 7, 9, 11, 13).
 */
class Tampa extends Scale
{
    private const AGREEMENT = ['Completo disaccordo', 'Parziale disaccordo', 'Parziale accordo', 'Completo accordo'];

    public static function key(): string
    {
        return 'tsk';
    }

    public static function name(): string
    {
        return 'Tampa Scale of Kinesiophobia (TSK)';
    }

    public static function category(): string
    {
        return 'Dolore';
    }

    public static function subcategory(): string
    {
        return 'Fattori psicosociali';
    }

    public static function assesses(): string
    {
        return 'Kinesiofobia (paura del movimento e di farsi male)';
    }

    public static function population(): string
    {
        return 'Dolore muscoloscheletrico, soprattutto cronico';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Valuta la kinesiofobia: la paura del movimento e di farsi male di nuovo legata al dolore. Il paziente indica quanto è d\'accordo con 13 affermazioni.'
            ."\n\n".'Totale da 13 a 52: più è alto, maggiore è la paura del movimento; le sottoscale TSK 1 e TSK 2 separano due componenti. Utile nel dolore persistente per riconoscere i fattori psicosociali che ostacolano il recupero.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return TampaResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function showTotal(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'In questi tempi, caratterizzati da una medicina ad alto contenuto tecnologico, manca spesso nella Sua cartella clinica una delle più importanti fonti di informazione: le Sue sensazioni riguardo a cosa sta accadendo al Suo corpo. '
            .'Le informazioni che Le chiediamo hanno lo scopo di colmare questa lacuna. '
            .'Per favore risponda alle seguenti domande mettendo una crocetta sulle risposte che descrivono meglio il suo modo di sentire, e non secondo quanto altri ritengono che Lei debba credere. '
            .'Questa non è una prova per verificare le Sue conoscenze mediche; noi intendiamo conoscere il Suo punto di vista.';
    }

    public static function questions(): array
    {
        $statements = [
            1 => 'Se svolgessi attività fisica temo che potrei farmi male',
            2 => 'Se cercassi di fronteggiare il dolore che provo, esso aumenterebbe',
            3 => 'Il mio corpo mi informa che ho qualche cosa di seriamente compromesso',
            5 => 'Le persone non stanno considerando il mio problema come si dovrebbe',
            6 => 'Il mio problema costituisce un rischio per il mio corpo per gli anni a venire',
            7 => 'Provare dolore significa sempre che ho danneggiato il mio corpo',
            9 => 'Temo di farmi del male accidentalmente',
            10 => 'Il modo più sicuro per evitare che il mio dolore aumenti è assicurarmi di non fare movimenti superflui',
            11 => 'Non avrei così tanto dolore se non ci fosse in me qualcosa di potenzialmente pericoloso',
            13 => 'Il mio dolore mi avverte quando interrompere l’attività fisica in modo da non danneggiarmi',
            14 => 'Per una persona nelle mie condizioni non è salutare svolgere attività fisica',
            15 => 'Non posso fare tutto ciò che le persone normali fanno perché con grande facilità mi faccio male',
            17 => 'Nessuno dovrebbe fare attività fisica quando prova dolore',
        ];

        return array_values(array_map(fn (int $number, string $text) => self::coded($number, $text, self::AGREEMENT, [1, 2, 3, 4]), array_keys($statements), $statements));
    }

    public static function domains(): array
    {
        return [
            'tsk1' => ['label' => 'TSK 1 (1, 2, 10, 14, 15, 17)', 'items' => ['q1', 'q2', 'q10', 'q14', 'q15', 'q17'], 'sum' => true],
            'tsk2' => ['label' => 'TSK 2 (3, 5, 6, 7, 9, 11, 13)', 'items' => ['q3', 'q5', 'q6', 'q7', 'q9', 'q11', 'q13'], 'sum' => true],
        ];
    }

    public static function scoreReading(): ?string
    {
        return 'Da 13 a 52, più alto = più paura del movimento. Per la versione a 13 domande non esiste un cut-off condiviso (il noto > 37 riguarda la versione a 17 domande). Minima variazione importante nella versione italiana: 5,5 punti, o il 18% (Monticone et al. 2016, lombalgia cronica).';
    }
}
