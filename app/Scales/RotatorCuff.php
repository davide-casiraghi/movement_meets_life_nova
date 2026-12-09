<?php

namespace App\Scales;

use App\Models\Scales\RotatorCuffResult;

/**
 * Rotator Cuff Quality of Life (RC-QOL), Italian version (Papalia R, Osti L, Leonardi F, Denaro V,
 * Maffulli N, Knee Surg Sports Traumatol Arthrosc 2010;18:1417-1424, Appendix). 34 questions on a
 * line from 0 (worst) to 100 (no problem), here 0-10 (x 10 points); the score is the mean of the
 * questions answered (0-100), also for each of the five sections (A-E).
 */
class RotatorCuff extends Scale
{
    private const PAIN_WORST = 'Dolore/difficoltà severa';

    private const PAIN_BEST = 'Nessun dolore/difficoltà';

    private const SECTIONS = [
        'symptoms' => ['A. Sintomi e disturbi fisici', 1, 16],
        'work' => ['B. Lavoro', 17, 20],
        'sport' => ['C. Attività ricreative e sport', 21, 24],
        'lifestyle' => ['D. Stile di vita', 25, 29],
        'social' => ['E. Aspetto sociale ed emozionale', 30, 34],
    ];

    public static function key(): string
    {
        return 'rcqol';
    }

    public static function name(): string
    {
        return 'Rotator Cuff Quality of Life (RC-QOL)';
    }

    public static function category(): string
    {
        return 'Arto superiore';
    }

    public static function subcategory(): string
    {
        return 'Spalla';
    }

    public static function assesses(): string
    {
        return 'Funzione e qualità della vita nelle patologie della cuffia dei rotatori';
    }

    public static function population(): string
    {
        return 'Lesioni della cuffia dei rotatori';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 10 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario sulla qualità di vita nelle patologie della cuffia dei rotatori, in 5 sezioni: sintomi e disturbi fisici, lavoro, sport e attività ricreative, stile di vita, aspetti sociali ed emotivi.'
            ."\n\n".'Punteggio da 0 a 100 (100 = nessun problema): media delle domande, in totale e per sezione.'
            ."\n\n".'Versione italiana: Papalia et al., Knee Surg Sports Traumatol Arthrosc 2010.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return RotatorCuffResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function percentOfAnswered(): bool
    {
        return true;
    }

    public static function questions(): array
    {
        $p = [self::PAIN_WORST, self::PAIN_BEST];
        $items = [
            1 => ['Con un’attività prolungata (più di mezz’ora) quanto dolore o disagio avverte sulla sua spalla?', ['Dolore severo', 'Nessun dolore'],
                'Sezione A. La prima sezione è correlata ai sintomi e ai disturbi fisici.'],
            ['Per quanto riguarda la funzione generale della sua spalla, quanto è turbato dalla rigidità o dalla diminuzione del movimento?', ['Disturbo severo', 'Per niente disturbo']],
            ['Per quanto riguarda la funzione generale della sua spalla e considerando la forza dei suoi muscoli, quanto è debole la spalla?', ['Totalmente debole', 'Per niente debole']],
            ['Nel fare il bagno o la doccia quanto dolore/difficoltà avverte a causa della sua spalla?', $p],
            ['Nell’indossare o togliere un abito al di sopra del capo, quanto dolore/difficoltà avverte a causa della sua spalla?', $p],
            ['Nel mettere una cintura nei passanti di un pantalone che lei sta indossando, quanto dolore/difficoltà avverte a causa della sua spalla?', $p],
            ['Nel tagliare il cibo per cucinare o durante i pasti, quanto dolore/difficoltà avverte a causa della sua spalla?', $p],
            ['Nello svolgere le faccende domestiche (per esempio pulire il pavimento/aspirare il tappeto, stirare vestiti, fare il letto, pulire vasi/pentole, pulire la vasca da bagno/bagno) quanto dolore/difficoltà avverte a causa della sua spalla?', $p],
            ['Nel trasportare da 4,5 a 6,8 kg (10 a 15 libbre) con il braccio attaccato al fianco (es. trasportare una ventiquattrore pesante, una piccola valigia, o una borsa della spesa), quanto dolore/difficoltà avverte a causa della sua spalla?', $p],
            ['Nel tagliare l’erba, rastrellare il prato, o spalare la neve, quanto dolore/difficoltà avverte a causa della sua spalla?', $p],
            ['Ha dolore/difficoltà nell’addormentarsi a causa della sua spalla?', $p],
            ['Si sveglia dal sonno a causa della sua spalla?', ['Sempre', 'Mai']],
            ['Nel guidare un veicolo a motore, quanto dolore/difficoltà avverte a causa della sua spalla?', $p],
            ['Nell’aprire e chiudere una porta con il braccio affetto, quanto dolore/difficoltà avverte a causa della sua spalla?', $p],
            ['Nell’allungarsi (per esempio verso la parte posteriore di una macchina) con il braccio affetto, quanto dolore/difficoltà avverte a causa della sua spalla?', $p],
            // Original: "Indicate the point ranging from 0 to 100 which most closely describes your overall present level of shoulder pain."
            ['Indichi il punto da 0 a 100 che più da vicino descrive il suo livello generale attuale di dolore alla spalla', $p],
            ['Nel lavorare con il braccio all’altezza della spalla, quanto dolore/difficoltà avverte a causa della sua spalla?', $p,
                'Sezione B. Le seguenti domande sono correlate al suo lavoro o occupazioni (per esempio, attività correlate al lavoro). Le domande riguardano la capacità che lei ha di svolgere la sua funzione a lavoro e fino a che punto la sua spalla influenzi le sue attività correlate al lavoro. '
                .'Se lei è studente/casalinga a tempo pieno, allora consideri ciò alla stessa stregua di un lavoro part-time. Consideri gli ultimi tre mesi. '
                .'Se lei non lavora per ragioni diverse non collegate alla problematica della spalla, passi alla domanda 21. '
                // Original: "Indicate, with a slash on the line, the point ranging from 0 to 100 that most closely represents your situation".
                .'Indichi, con un segno sulla linea, il punto da 0 a 100 che più da vicino rappresenta la sua situazione.'],
            ['Nel lavorare con il braccio al di sopra del livello della spalla, quanto dolore/difficoltà avverte a causa della sua spalla?', $p],
            ['Per quanto tempo è stato coinvolto con giorni di assenza dal lavoro a causa dei problemi o ricadute riguardanti la sua spalla? (Faccia un segno all’estremità sinistra se è inabile al lavoro a causa della sua spalla)', ['Molto coinvolto', 'Per niente coinvolto']],
            ['Per quanto tempo è stato preoccupato che le attività svolte a lavoro avessero potuto peggiorare lo stato della sua spalla? (Faccia un segno all’estremità sinistra se è inabile al lavoro a causa della sua spalla)', ['Sempre', 'Mai']],
            ['Nel partecipare in generale ad attività sportive, quanto dolore/difficoltà avverte a causa della sua spalla?', $p,
                'Sezione C. Le seguenti domande riguardano le sue attività ricreative e partecipazione a sport o a competizioni. Le domande riguardano il punto fin dove il suo dolore alla spalla incide sulla capacità funzionale e sulla partecipazione a queste attività. '
                .'Se lei non è coinvolto in nessuna attività sportiva passi alla domanda 25.'],
            ['Nel partecipare a sport con gli arti superiori (per esempio baseball, tennis, golf, pallavolo, nuoto, lancio) quanto dolore/difficoltà avverte a causa della sua spalla?', $p],
            ['Per quanto tempo è stato preoccupato che le attività ricreative/sportive potessero peggiorare lo stato della sua spalla?', ['Sempre', 'Mai']],
            ['Riguardo il suo attuale livello di rendimento ricreativo o atletico, come può essere paragonabile con il livello prima dell’infortunio?', ['Totalmente limitato', 'Per niente limitato']],
            ['Quanto spesso è preoccupato/a della sicurezza generale (per esempio portando in braccio un bambino piccolo, lavorando in giardino, salendo una scala, usando attrezzi elettronici) a causa della sua spalla infortunata?', ['Sempre', 'Mai'],
                'Sezione D. Le seguenti domande riguardano il suo stile di vita. Le domande interessano il suo stile di vita in generale, e l’entità con la quale il suo dolore alla spalla limita le altre sue attività oltre a quelle correlate al suo lavoro e sport/attività ricreative. Consideri gli ultimi tre mesi.'],
            ['Quanto è stato limitato il suo divertimento dal problema alla spalla?', ['Totalmente limitato', 'Nessuna limitazione']],
            ['Quanto spesso percepisce il problema alla spalla?', ['Sempre', 'Mai']],
            ['Per quanto riguarda il suo stile di vita come relazione tra voi e la vostra famiglia, quanto spesso è turbato a causa della sua spalla?', ['Tutto il tempo', 'Mai']],
            ['Lei ha avuto un problema di spalla per qualche tempo. Durante questo periodo, ha modificato il suo stile di vita per evitare attività che potessero danneggiare la spalla?', ['Totalmente modificato', 'Nessuna modifica']],
            ['Trova difficoltà nel prendere decisioni a casa o a lavoro a causa del suo problema alla spalla?', ['Estrema difficoltà', 'Nessuna difficoltà'],
                'Sezione E. Le seguenti domande riguardano l’aspetto sociale ed emozionale del vostro problema alla spalla. Le domande riguardano il modo in cui i suoi atteggiamenti e le sue sensazioni sono in relazione al dolore della spalla. Consideri gli ultimi tre mesi.'],
            ['Lei è tranquillo, o è molto preoccupato di dormire la notte a causa del problema alla spalla?', ['Estrema preoccupazione', 'Nessuna preoccupazione']],
            ['Ha paura di un re-infortunio alla spalla?', ['Estrema paura', 'Nessuna paura']],
            ['Prova difficoltà psicologica durante l’attività sessuale a causa del suo problema alla spalla?', ['Estrema difficoltà', 'Nessuna difficoltà']],
            ['Il problema alla spalla interferisce con la sua capacità di socializzare con amici e famiglia?', ['Inabile a socializzare', 'Pienamente abile a socializzare']],
        ];

        $questions = [];
        foreach ($items as $number => $item) {
            [$text, [$worst, $best]] = $item;
            // As in the original, a line from 0 to 100 (VAS): a click puts the X, the value (0-100, the points) is estimated from where it is.
            $question = ['section' => $item[2] ?? null, 'optional' => $number >= 17 && $number <= 24, 'vas' => ['worst' => $worst, 'best' => $best, 'max' => 100]]
                + self::zeroToTen($number, $text);
            $question['options'] = [];
            foreach (range(0, 100) as $value) {
                $question['options'][(string) $value] = ['label' => (string) $value, 'score' => $value];
            }
            $questions[] = $question;
            if ($number === 16) {
                $questions[] = self::text('physical_comments', 'Ci sono dei problemi fisici di cui lei vorrebbe parlare?');
            } elseif ($number === 20) {
                $questions[] = self::text('work_comments', 'Ci sono dei problemi occupazionali di cui lei vorrebbe parlare?');
            }
        }

        return $questions;
    }

    public static function domains(): array
    {
        return array_map(fn (array $section) => [
            'label' => $section[0].' ('.$section[1].'-'.$section[2].')',
            'items' => array_map(fn (int $n) => 'q'.$n, range($section[1], $section[2])),
        ], self::SECTIONS);
    }

    public static function showTotal(): bool
    {
        return true;
    }

    public static function totalNote(): ?string
    {
        return 'Media delle domande a cui il paziente ha risposto, ognuna da 0 a 100: da 0 (qualità di vita peggiore) a 100 (nessun problema alla spalla). '
            .'Le sezioni B (lavoro) e C (sport) si saltano se non riguardano il paziente.';
    }

    public static function scoreReading(): ?string
    {
        return 'Da 0 a 100, più alto è meglio (100 = nessun problema alla spalla). Minima variazione clinicamente rilevante (MCID): da 7 a 14 punti (Eubank et al. 2017).';
    }
}
