<?php

namespace App\Scales;

use App\Models\Scales\QuickDashResult;

/**
 * QuickDASH (Disability of the Arm, Shoulder and Hand), Italian version (Institute for Work &
 * Health 2003, Italian translation of GLOBE). Answers 1-5; a score is (mean of the answers - 1)
 * x 25, from 0 (no disability) to 100: questions 1-11 (at least 10 answered), and the optional
 * modules "lavorativo" and "attività sportive/ricreative" (all four questions answered).
 */
class QuickDash extends Scale
{
    /** Points of the answers 1-5: (answer - 1) x 25, so a mean of them is the QuickDASH score. */
    private const POINTS = [0, 25, 50, 75, 100];

    private const DIFFICULTY = ['Nessuna difficoltà', 'Lieve difficoltà', 'Discreta difficoltà', 'Notevole difficoltà', 'Non ci sono riuscito'];

    public static function key(): string
    {
        return 'quickdash';
    }

    public static function name(): string
    {
        return 'Questionario per l’arto superiore QuickDASH';
    }

    public static function category(): string
    {
        return 'Arto superiore';
    }

    public static function subcategory(): string
    {
        return 'Generale';
    }

    public static function assesses(): string
    {
        return 'Disabilità e sintomi dell’arto superiore';
    }

    public static function population(): string
    {
        return 'Disturbi muscoloscheletrici dell’arto superiore (spalla, gomito, polso, mano)';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Versione breve del DASH: valuta disabilità e sintomi dell\'arto superiore nel suo insieme (spalla, gomito, polso, mano) con 11 domande su attività quotidiane, dolore, formicolio, sonno e partecipazione.'
            ."\n\n".'Punteggio da 0 (nessuna disabilità) a 100. I moduli facoltativi lavorativo e attività sportive/ricreative danno due punteggi separati. Adatto a qualsiasi disturbo muscoloscheletrico dell\'arto superiore.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return QuickDashResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Il presente questionario riguarda i Suoi sintomi e la Sua capacità di compiere alcune azioni. Risponda a ogni domanda facendo riferimento al Suo stato durante l\'ultima settimana. '
            .'Se non ha avuto l\'opportunità di eseguire una delle azioni durante l\'ultima settimana, risponda alla domanda provando a immaginare come avrebbe potuto eseguirla. '
            .'Non importa con quale mano o braccio Lei esegue l’azione; risponda in base alla Sua capacità di compierla e senza tenere conto del modo in cui la compie.';
    }

    public static function questions(): array
    {
        $actions = 'Valuti la sua capacità di eseguire le seguenti azioni durante l\'ultima settimana.';
        $symptoms = 'Valuti l’intensità dei seguenti sintomi durante l’ultima settimana.';
        $everyRow = 'Indichi su ogni riga il numero che meglio descrive la sua capacità fisica durante l\'ultima settimana. Ha avuto difficoltà:';
        $work = 'MODULO LAVORATIVO (OPZIONALE). Le seguenti domande si riferiscono all’impatto del suo problema al braccio, alla spalla o alla mano sul suo lavoro (compreso il lavoro in casa se questa è la sua attività principale).';
        $sport = 'MODULO ATTIVITÀ SPORTIVE/RICREATIVE (OPZIONALE). Le seguenti domande si riferiscono all\'impatto del Suo problema al braccio, alla spalla o alla mano sulla Sua capacità di suonare il Suo strumento musicale o praticare il Suo sport, o su entrambe le attività. '
            .'Se pratica più di uno sport o suona più di uno strumento (o fa entrambe le cose) risponda facendo riferimento all\'attività che è più importante per lei.';

        return [
            self::coded(1, 'Svitare il coperchio di un barattolo ben chiuso o nuovo.', self::DIFFICULTY, self::POINTS, $actions),
            self::coded(2, 'Fare lavori domestici pesanti (es. lavare i pavimenti o i vetri)', self::DIFFICULTY, self::POINTS),
            self::coded(3, 'Portare la borsa della spesa o una ventiquattrore', self::DIFFICULTY, self::POINTS),
            self::coded(4, 'Lavarsi la schiena', self::DIFFICULTY, self::POINTS),
            self::coded(5, 'Usare un coltello per tagliare del cibo', self::DIFFICULTY, self::POINTS),
            self::coded(6, 'Attività ricreative nelle quali si fa forza o si prendono colpi sul braccio, sulla spalla o sulla mano (es. usare il martello, giocare a tennis o a golf, ecc.)', self::DIFFICULTY, self::POINTS),
            self::coded(7, 'Durante la settimana passata, in che misura il suo problema al braccio, alla spalla o alla mano ha interferito con le normali attività sociali con la famiglia, gli amici, i vicini di casa i gruppi di cui fa parte?', ['Per nulla', 'Molto poco', "Un po'", 'Molto', 'Moltissimo'], self::POINTS),
            self::coded(8, 'Durante la settimana passata è stato limitato nel suo lavoro o in altre attività quotidiane abituali a causa del suo problema al braccio, alla spalla o alla mano?', ['Non mi ha limitato per nulla', 'Mi ha limitato leggermente', 'Mi ha limitato discretamente', 'Mi ha limitato molto', 'Non ci sono riuscito'], self::POINTS),
            self::coded(9, 'Dolore al braccio, alla spalla o alla mano', ['Nessuno', 'Lieve', 'Discreto', 'Forte', 'Estremo'], self::POINTS, $symptoms),
            self::coded(10, 'Formicolio (sensazione di punture di spillo) al braccio, alla spalla o alla mano', ['Nessuno', 'Lieve', 'Discreto', 'Forte', 'Estremo'], self::POINTS),
            self::coded(11, 'Durante l\'ultima settimana quanta difficoltà ha incontrato nel dormire a causa del dolore al braccio, alla spalla o alla mano?', ['Nessuna difficoltà', 'Lieve difficoltà', 'Discreta difficoltà', 'Notevole difficoltà', 'Non sono riuscito a dormire'], self::POINTS),
            self::text('work_activity', 'Indichi qual è il suo lavoro/attività', $work),
            self::coded(12, 'A utilizzare la Sua tecnica abituale per lavorare?', self::DIFFICULTY, self::POINTS, $everyRow, optional: true),
            self::coded(13, 'A svolgere il Suo lavoro abituale a causa del dolore al braccio, alla spalla o alla mano?', self::DIFFICULTY, self::POINTS, optional: true),
            self::coded(14, 'A fare il lavoro bene come vorrebbe?', self::DIFFICULTY, self::POINTS, optional: true),
            self::coded(15, 'A dedicare al Suo lavoro la consueta quantità di tempo?', self::DIFFICULTY, self::POINTS, optional: true),
            self::text('sport_activity', 'Indichi quale sport o strumento è il più importante per lei', $sport),
            self::coded(16, 'A utilizzare la Sua tecnica abituale per suonare il suo strumento o praticare il suo sport?', self::DIFFICULTY, self::POINTS, $everyRow, optional: true),
            self::coded(17, 'A suonare il suo strumento o praticare il suo sport a causa del dolore al braccio, alla spalla o alla mano?', self::DIFFICULTY, self::POINTS, optional: true),
            self::coded(18, 'A suonare il suo strumento o praticare il suo sport bene come vorrebbe?', self::DIFFICULTY, self::POINTS, optional: true),
            self::coded(19, 'A dedicare al suo strumento o al suo sport la consueta quantità di tempo?', self::DIFFICULTY, self::POINTS, optional: true),
        ];
    }

    public static function domains(): array
    {
        return [
            'disability' => ['label' => 'QuickDASH (domande 1-11)', 'items' => array_map(fn (int $n) => 'q'.$n, range(1, 11)), 'min' => 10],
            'work' => ['label' => 'Modulo lavorativo (12-15)', 'items' => ['q12', 'q13', 'q14', 'q15'], 'min' => 4],
            'sport' => ['label' => 'Modulo attività sportive/ricreative (16-19)', 'items' => ['q16', 'q17', 'q18', 'q19'], 'min' => 4],
        ];
    }

    public static function domainsNote(): ?string
    {
        return 'Punteggi da 0 (nessuna disabilità) a 100 (massima disabilità): (media delle risposte − 1) × 25. Il QuickDASH richiede almeno 10 risposte su 11, ogni modulo tutte e 4.';
    }

    public static function scoreReading(): ?string
    {
        return 'Da 0 a 100, più basso è meglio. Nella popolazione generale il punteggio cresce con l’età: in media circa 5 tra i 20 e i 29 anni, tra 13 (uomini) e 22 (donne) tra i 70 e i 79 anni (Aasheim e Finsen 2014). Minima variazione clinicamente rilevante (MCID): circa 8 punti nel dolore di spalla (Mintken et al. 2009); altri studi indicano fino a 14 punti.';
    }
}
