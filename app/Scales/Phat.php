<?php

namespace App\Scales;

use App\Models\Scales\PhatResult;

/**
 * Perth Hamstring Assessment Tool (PHAT), Italian translation by Claude (not official) of the
 * English original (Blakeney WG et al., Knee Surg Sports Traumatol Arthrosc 2016, Appendix).
 * 8 items: pain 1A-1C (10 - answer, 0-30), time without discomfort 2A-2C (0-45), activity level
 * 3 (0-15), tenderness 4 (0-10). Total 0-100, higher is better.
 */
class Phat extends Scale
{
    public static function key(): string
    {
        return 'phat';
    }

    public static function name(): string
    {
        return 'Perth Hamstring Assessment Tool (PHAT)';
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
        return 'Dolore e funzione nell’avulsione prossimale degli hamstring';
    }

    public static function population(): string
    {
        return 'Avulsione prossimale dei tendini hamstring (prima e dopo la chirurgia)';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario breve per l’avulsione prossimale dei tendini hamstring dalla tuberosità ischiatica: dolore (da seduto, in allungamento, a riposo), tempo massimo senza fastidio da seduti, alla guida e nella corsa, livello di attività e dolorabilità locale.'
            ."\n\n".'Punteggio da 0 a 100: più è alto, migliore è la funzione. Pensato per valutare la disabilità prima dell’intervento e seguire il recupero dopo. Secondo gli autori una variazione di più di 5,9 punti è significativa; la minima variazione rilevabile con il 95% di confidenza è di 16,4 punti.'
            ."\n\n".'Originale: Blakeney et al., Knee Surg Sports Traumatol Arthrosc 2016. La traduzione italiana non è ufficiale: vedi la nota per il terapista.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return PhatResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function questions(): array
    {
        $pain = function (int $number, string $code, string $text, ?string $section = null) {
            // As in the original, a line from 0 to 10 (VAS): a click puts the X, the value is the distance in mm
            // from the left end (0-100), the pain is mm / 10 (34 mm = 3,4) and the score 10 - pain (6,6).
            $question = ['code' => $code, 'section' => $section, 'vas' => ['worst' => 'Nessun dolore', 'best' => 'Dolore massimo', 'max' => 100, 'scale' => 10]] + self::zeroToTen($number, $text);
            $question['options'] = [];
            foreach (range(0, 100) as $mm) {
                $question['options'][(string) $mm] = ['label' => (string) $mm, 'score' => round(10 - $mm / 10, 1)];
            }

            return $question;
        };
        $time = fn (int $number, string $code, string $text, ?string $section = null) => ['code' => $code, 'section' => $section]
            + self::choice($number, $text, [[0, '0 minuti'], [5, '1-10 minuti'], [8, '11-30 minuti'], [12, '31-60 minuti'], [15, '> 60 minuti']]);

        return [
            $pain(1, '1A', 'Stando seduto', '1. Segni su ciascuna linea il punto tra 0 e 10 che descrive meglio il suo dolore (0 = nessun dolore, 10 = dolore massimo; un solo segno per linea).'),
            $pain(2, '1B', 'Allungandosi con un passo lungo (stride-out stretch)'),
            $pain(3, '1C', 'A riposo'),
            $time(4, '2A', 'Stare seduto su una sedia', '2. Qual è il tempo massimo per cui riesce a svolgere queste attività senza avvertire fastidio? (Una risposta per attività)'),
            $time(5, '2B', 'Guidare l’auto'),
            $time(6, '2C', 'Correre'),
            ['code' => '3'] + self::choice(7, 'Quale descrive meglio il suo attuale livello di attività?', [
                [15, 'Riesco a praticare pienamente lo sport'],
                [10, 'Riesco a correre, ma non a praticare pienamente lo sport'],
                [5, 'Non riesco a correre senza dolore'],
                [0, 'Ho dolore camminando'],
            ]),
            ['code' => '4'] + self::choice(8, 'Ha dolorabilità locale (dolore alla pressione) sugli hamstring o sul gluteo?', [
                [10, 'Nessuna'],
                [5, 'Lieve'],
                [0, 'Più che lieve'],
            ]),
        ];
    }

    public static function totalNote(): ?string
    {
        return 'Da 0 a 100, più alto è meglio: dolore 1A-1C (10 − dolore segnato sulla linea, con un decimale; 0-30), tempo senza fastidio 2A-2C (0-45), livello di attività (0-15), dolorabilità locale (0-10).';
    }

    public static function therapistNote(): ?string
    {
        return 'Traduzione italiana NON ufficiale e non validata, fatta da Claude (l’assistente AI del gestionale) dal questionario inglese originale (Blakeney et al., Knee Surg Sports Traumatol Arthrosc 2016, Appendice), perché manca una versione italiana. Confronta i punteggi con cautela con quelli della letteratura.'
            ."\n\n".'Il dolore (domanda 1) si segna con una X su una linea da 0 a 10, come nell’originale; il valore è la distanza della X dall’inizio della linea, al decimo (34 mm = 3,4). "Stride-out stretch" è l’allungamento degli hamstring fatto con un passo lungo in avanti.';
    }

    public static function scoreReading(): ?string
    {
        return 'Più alto è meglio. Secondo gli autori una variazione di più di 5,9 punti (errore di misura, SEM) è significativa; la minima variazione rilevabile con il 95% di confidenza è di 16,4 punti (Blakeney et al. 2017): variazioni più piccole possono essere errore di misura.';
    }
}
