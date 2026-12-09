<?php

namespace App\Scales;

use App\Models\Scales\PrteeResult;

/**
 * Patient-Rated Tennis Elbow Evaluation (PRTEE), Italian version (Cacchio A et al., Phys Ther
 * 2012;92(8), eAppendix). Pain (5 questions, 0-50) + function (specific 0-60 + usual 0-40, halved:
 * 0-50) = total 0 (best) to 100 (worst).
 */
class Prtee extends Scale
{
    private const PAIN = "0 = nessun dolore\n10 = peggior dolore immaginabile";

    private const DIFFICULTY = "0 = nessuna difficoltà\n10 = impossibile da svolgere";

    public static function key(): string
    {
        return 'prtee';
    }

    public static function name(): string
    {
        return 'Patient-Rated Tennis Elbow Evaluation (PRTEE)';
    }

    public static function category(): string
    {
        return 'Arto superiore';
    }

    public static function subcategory(): string
    {
        return 'Gomito';
    }

    public static function assesses(): string
    {
        return 'Funzione e dolore nella LET';
    }

    public static function population(): string
    {
        return 'Epicondilite laterale (LET)';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario per l\'epicondilite laterale (gomito del tennista): dolore e difficoltà nelle attività specifiche e abituali nell\'ultima settimana.'
            ."\n\n".'Totale da 0 (migliore) a 100 (peggiore): dolore (0-50) + metà della funzione (0-50).'
            ."\n\n".'Versione italiana: Cacchio et al., Phys Ther 2012.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return PrteeResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Le seguenti domande ci aiuteranno a capire la difficoltà che Lei ha avuto ad usare il suo braccio nella scorsa settimana. '
            .'Lei dovrà dare una singola risposta per ciascuna domanda indicando il punteggio, su una scala da 0 a 10, che ritiene meglio descriva i Suoi sintomi al braccio relativi alla settimana scorsa. '
            .'Se Lei non ha svolto una delle sottostanti attività a causa del dolore o perché le era impossibile, Lei dovrebbe cerchiare il “10”. '
            .'Se Lei non è sicuro/a indichi il punteggio che meglio esprime il massimo della Sua capacità possibile ad usare il braccio. '
            .'Se Lei non compie mai una delle sottostanti attività non risponda alla relativa domanda e tracci una linea sulla domanda relativa all’attività che non compie mai.';
    }

    public static function questions(): array
    {
        $pain = [
            'A riposo',
            'Durante un movimento ripetitivo del braccio',
            'Trasportando le buste della spesa',
            'Quando il suo dolore era minimo',
            'Quando il suo dolore era massimo',
        ];
        $activities = [
            'Aprire una maniglia o girare una chiave',
            'Portare una borsa o una busta della spesa per i manici',
            'Portare alla bocca una tazza di cappuccino o un bicchiere di latte',
            'Aprire un barattolo',
            'Indossare i pantaloni',
            'Strizzare uno straccio o un asciugamano bagnato',
            'Cura della persona (vestirsi, lavarsi)',
            'Lavori domestici (pulizia, manutenzione)',
            'Attività lavorativa',
            'Attività ricreative o sportive',
        ];
        $sections = [
            1 => '1. Dolore nel braccio infortunato. Quantifichi il dolore medio del suo braccio durante la scorsa settimana cerchiando il numero che meglio descrive il Suo dolore su una scala da 0–10. '
                .'Dove zero (0) indica che Lei non aveva alcun dolore, mentre dieci (10) indica che Lei aveva il peggior dolore immaginabile. Quantifichi il suo dolore:',
            6 => '2. Disabilità funzionale. A. Attività specifiche. Quantifichi la difficoltà che Lei ha provato nel compiere ciascuno dei compiti indicati in basso, durante la scorsa settimana, '
                .'cerchiando il numero che meglio descrive la Sua difficoltà su una scala da 0 a 10. Dove zero (0) indica nessuna difficoltà, mentre dieci (10) indica che il compito era così difficile da non poterlo svolgere.',
            12 => 'B. Attività abituali. Quantifichi la difficoltà che Lei ha provato nel compiere le sue attività abituali in ciascuna delle aree indicate, durante la scorsa settimana, '
                .'cerchiando il numero che meglio descrive la Sua difficoltà su una scala da 0 a 10. Per “attività abituali” si intendono quelle attività che Lei svolgeva prima che iniziasse il dolore al braccio. '
                .'Un valore pari a zero (0) indica nessuna difficoltà, mentre un valore pari a dieci (10) indica che il compito era così difficile da rendere impossibile ogni forma di attività abituale.',
        ];

        $questions = [];
        foreach ($pain as $index => $text) {
            $questions[] = ['section' => $sections[$index + 1] ?? null] + self::zeroToTen($index + 1, $text, self::PAIN);
        }
        // The function counts half: 0-10 is 0-5 points. A never performed activity is not answered.
        foreach ($activities as $index => $text) {
            $number = $index + 6;
            $question = ['section' => $sections[$number] ?? null, 'optional' => true] + self::zeroToTen($number, $text, self::DIFFICULTY);
            foreach ($question['options'] as $value => $option) {
                $question['options'][$value]['score'] = (int) $value / 2;
            }
            $questions[] = $question;
        }
        $questions[] = self::text('comments', 'Commenti');

        return $questions;
    }

    public static function domains(): array
    {
        return [
            'pain' => ['label' => 'Dolore (1-5)', 'items' => ['q1', 'q2', 'q3', 'q4', 'q5'], 'sum' => true],
            'function' => ['label' => 'Funzione (6-15, metà della somma)', 'items' => ['q6', 'q7', 'q8', 'q9', 'q10', 'q11', 'q12', 'q13', 'q14', 'q15'], 'sum' => true],
        ];
    }

    public static function showTotal(): bool
    {
        return true;
    }

    public static function totalNote(): ?string
    {
        return 'Punteggio totale = Dolore (0-50) + Funzione ((Attività specifiche 0-60 + Attività abituali 0-40) / 2, 0-50): da 0 (migliore) a 100 (peggiore). '
            .'Il dolore e la disabilità contribuiscono in egual misura. Una domanda lasciata in bianco perché l’attività non si compie mai non conta; '
            .'se tutte le domande di una sottoscala sono in bianco, si può attribuirle il risultato medio delle altre sottoscale.';
    }

    public static function scoreReading(): ?string
    {
        return 'Da 0 a 100, più basso è meglio. Minima variazione clinicamente rilevante: 7 punti (22%) per un piccolo miglioramento, 11 punti (37%) per un miglioramento netto (Poltawski e Watson 2011); con punteggi iniziali alti servono variazioni maggiori.';
    }
}
