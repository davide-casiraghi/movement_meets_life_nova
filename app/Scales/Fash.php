<?php

namespace App\Scales;

use App\Models\Scales\FashResult;

/**
 * Functional Assessment Scale for Acute Hamstring Injuries (FASH), Italian translation by Claude
 * (not official) of the French version FASH-F (Locquet M et al., Disabil Rehabil 2019; original:
 * Malliaropoulos N et al., Br J Sports Med 2014). Ten questions up to 10 points: total 0-100
 * (100: no impact of the symptoms on function and sport).
 */
class Fash extends Scale
{
    private const PAIN = "0 = dolore insopportabile\n10 = nessun dolore";

    public static function key(): string
    {
        return 'fash';
    }

    public static function name(): string
    {
        return 'Functional Assessment Scale for Acute Hamstring Injuries (FASH)';
    }

    public static function category(): string
    {
        return 'Arto inferiore';
    }

    public static function subcategory(): string
    {
        return 'Anca';
    }

    public static function assesses(): string
    {
        return 'Lesione acuta degli hamstring';
    }

    public static function population(): string
    {
        return 'Lesioni acute degli hamstring (sportivi)';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 10 minuti';
    }

    public static function description(): ?string
    {
        return 'Misura la gravità e l’impatto dei sintomi di una lesione acuta degli hamstring (ischiocrurali) sulla funzione e sull’attività sportiva: dolore a riposo, nel cammino, nella corsa e nello sprint, negli allungamenti statico e dinamico e nell’affondo, ripresa dell’allenamento, esercizio Nordic e salti su una gamba.'
            ."\n\n".'Punteggio da 0 a 100: 0 = impatto molto importante dei sintomi sulla funzione e sullo sport, 100 = nessun impatto. Richiede circa 10 minuti. Utile per seguire il recupero e il ritorno allo sport.'
            ."\n\n".'Originale: Malliaropoulos et al., Br J Sports Med 2014; versione francese FASH-F: Locquet et al., Disabil Rehabil 2019. La traduzione italiana non è ufficiale: vedi la nota per il terapista.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return FashResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Risponda alle seguenti domande selezionando la risposta che corrisponde meglio al suo stato.';
    }

    public static function questions(): array
    {
        return [
            self::zeroToTen(1, 'Se ha avuto una lesione acuta degli hamstring (ischiocrurali), valuti il suo dolore e/o fastidio attuale:', "0 = dolore/sintomi insopportabili\n10 = nessun dolore/nessun sintomo"),
            self::choice(2, 'Attualmente pratica la sua attività sportiva, il suo allenamento o qualsiasi altra attività fisica?', [
                [0, 'No, per niente'],
                [4, 'Programma di allenamento adattato'],
                [7, 'Livello di allenamento adeguato ma diverso da prima della lesione'],
                [10, 'Posso allenarmi/partecipare ad attività fisiche come prima'],
            ]),
            self::zeroToTen(3, 'Quanto è intenso il suo dolore quando cammina?', self::PAIN),
            self::zeroToTen(4, 'Quanto è intenso il suo dolore quando fa jogging o corre a ritmo lento?', self::PAIN),
            self::zeroToTen(5, 'Quanto è intenso il suo dolore quando accelera o fa uno sprint di 30 metri?', self::PAIN),
            self::zeroToTen(6, 'Quanto è intenso il suo dolore durante l’allungamento statico degli hamstring (piegandosi in avanti, a gambe tese, per toccarsi le dita dei piedi)?', self::PAIN),
            self::zeroToTen(7, 'Quanto è intenso il suo dolore durante l’allungamento dinamico degli hamstring (sollevando davanti a sé la gamba tesa)?', self::PAIN),
            self::zeroToTen(8, 'Prova fastidio in posizione di affondo, con tutto il peso del corpo in avanti?', self::PAIN),
            self::choice(9, 'Riesce a eseguire un esercizio Nordic (esercizio in coppia in cui si resiste a una caduta in avanti, controllata dagli hamstring per tutta l’ampiezza del movimento fino al suolo)?', [
                [0, 'No, non riesco per niente a controllare la caduta in avanti'],
                [4, 'Riesco a controllare la caduta in avanti per meno di metà dell’ampiezza verso il suolo (< 50%)'],
                [7, 'Riesco a controllare la caduta in avanti per più di metà dell’ampiezza, ma non fino al suolo (> 50%)'],
                [10, 'Sì, riesco a eseguire questo test funzionale controllando la caduta in avanti per tutta l’ampiezza'],
            ]),
            self::choice(10, 'Quanti salti su una gamba sola, alla massima distanza, riesce a fare?', [
                [0, 'Nessuno'],
                [4, 'Riesco a farne solo uno'],
                [5, 'Riesco a farne due'],
                [10, 'Riesco a farne tre o più'],
            ]),
        ];
    }

    public static function totalNote(): ?string
    {
        return 'Da 0 a 100: 0 = impatto molto importante dei sintomi sulla funzione e sullo sport, 100 = nessun impatto.';
    }

    public static function therapistNote(): ?string
    {
        return 'Traduzione italiana NON ufficiale e non validata, fatta da Claude (l’assistente AI del gestionale) dalla versione francese FASH-F (Locquet et al., Disabil Rehabil 2019), perché manca una versione italiana. Confronta i punteggi con cautela con quelli della letteratura.'
            ."\n\n".'Domanda 10: nel modulo francese i punti sono 0, 4, 5 e 10 ("riesco a farne due" vale 5), mentre nelle domande 2 e 9 la risposta equivalente vale 7. Sono stati lasciati come nel modulo; potrebbe essere un refuso.'
            ."\n\n".'Il modulo francese ha anche le figure degli esercizi delle domande 6, 7, 8 e 9, che qui non ci sono.';
    }

    public static function scoreReading(): ?string
    {
        return 'Da 0 a 100, più alto è meglio: gli atleti sani ottengono quasi il massimo (mediana 99, Malliaropoulos et al. 2014; media 97,5 nella versione tedesca). Una minima variazione clinicamente rilevante (MCID) non è stabilita.';
    }
}
