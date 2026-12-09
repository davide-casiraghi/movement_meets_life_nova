<?php

namespace App\Scales;

use App\Models\Scales\PrwheResult;

/**
 * Patient Rated Wrist/Hand Evaluation (PRWHE), Italian version validated by the Società Italiana
 * di Chirurgia della Mano (J Hand Surg Eur 2012;37:863-870). Pain (1-5, 0-50) + half of the
 * function (6-15, 0-100): total 0 (best) to 100 (worst). The aesthetics are optional, not scored.
 */
class Prwhe extends Scale
{
    private const PAIN = "0 = nessun dolore\n10 = dolore massimo";

    private const DIFFICULTY = "0 = nessuna difficoltà\n10 = difficoltà massima";

    public static function key(): string
    {
        return 'prwhe';
    }

    public static function name(): string
    {
        return 'Patient Rated Wrist/Hand Evaluation (PRWHE)';
    }

    public static function category(): string
    {
        return 'Arto superiore';
    }

    public static function subcategory(): string
    {
        return 'Polso e mano';
    }

    public static function assesses(): string
    {
        return 'Dolore, funzione e aspetto estetico';
    }

    public static function population(): string
    {
        return 'Disturbi muscoloscheletrici di mano e polso';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario per i disturbi muscoloscheletrici di polso e mano (es. fratture del radio distale, artrosi, tendinopatie, esiti di chirurgia). Valuta dolore e funzione (attività specifiche e usuali); l\'aspetto estetico è facoltativo.'
            ."\n\n".'Totale da 0 (ottimo) a 100 (pessimo): dolore (0-50) + metà della funzione (0-50).'
            ."\n\n".'Versione italiana: Società Italiana di Chirurgia della Mano, J Hand Surg Eur 2012.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return PrwheResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Gentile Signora, Egregio Signore, le seguenti domande ci aiutano a comprendere il grado di difficoltà che lei ha avuto a causa dei disturbi al polso o alla mano nell’ultima settimana. '
            .'Quantifichi sulla scala da 0 a 10 la sintomatologia MEDIA del polso o della mano nell’ultima settimana. Per favore risponda a TUTTE le domande. '
            .'Se nell’ultima settimana non ha eseguito una certa attività, per favore, stimi il dolore o la difficoltà che si aspetta avrebbe potuto percepire. '
            .'Se non ha MAI eseguito una certa attività con la mano malata, non risponda a quella domanda. '
            .'La valutazione dell’ASPETTO ESTETICO è opzionale.';
    }

    public static function questions(): array
    {
        $pain = [
            'A riposo',
            'Eseguendo movimenti ripetuti del polso/mano',
            'Sollevando un oggetto pesante',
            'Quando fa più male',
        ];
        $specific = [
            'Girare la maniglia di una porta usando la mano malata',
            'Tagliare la carne tenendo il coltello con la mano malata',
            'Allacciare i bottoni della camicia',
            'Sollevarsi da una sedia, spingendosi sulla mano malata',
            'Portare un oggetto del peso di circa 5 kg con la mano malata',
            'Usare la carta igienica con la mano malata',
        ];
        $usual = [
            'Attività di cura della propria persona (vestirsi, lavarsi, etc)',
            'Lavori domestici (pulire, sbrigare le faccende)',
            'Lavoro (occupazione o lavoro giornaliero)',
            'Attività ricreative e del tempo libero',
        ];
        $sections = [
            1 => 'Dolore. Misuri sulla scala da 0 a 10 l’intensità di dolore che quantifica la sintomatologia media del polso/mano nell’ultima settimana. '
                .'Metta una crocetta sul numero che descrive l’intensità del suo dolore nell’ultima settimana. Zero significa nessun dolore e 10 significa massimo dolore. '
                .'(Per massimo dolore intendiamo il dolore più intenso mai provato o quello che impedisce di compiere l’azione richiesta.) Stimi l’intensità del dolore:',
            6 => 'Funzione. A. Attività specifiche. Stimi sulla scala da 0 a 10 la difficoltà avvertita nell’ultima settimana eseguendo una delle seguenti azioni specifiche. '
                .'Metta una crocetta sul numero che descrive la difficoltà ad eseguire l’azione nell’ultima settimana. '
                .'Zero significa nessuna difficoltà e 10 significa massima difficoltà (cioè che l’attività specifica non era eseguibile).',
            12 => 'B. Attività usuali. Misuri sulla scala da 0 a 10 la difficoltà avvertita nell’ultima settimana eseguendo le attività della vita quotidiana. '
                .'Attività “usuale” significa attività della vita quotidiana svolta prima di avere un problema con il polso o con la mano. '
                .'Metta una crocetta sul numero che descrive la difficoltà ad eseguire l’azione nell’ultima settimana. '
                .'Zero significa nessuna difficoltà e 10 significa massima difficoltà (cioè che l’attività specifica non era eseguibile).',
        ];

        $questions = [];
        foreach ($pain as $index => $text) {
            $questions[] = ['section' => $sections[$index + 1] ?? null] + self::zeroToTen($index + 1, $text, self::PAIN);
        }
        $questions[] = self::zeroToTen(5, 'Quanto spesso avverte dolore?', "0 = mai\n10 = sempre");
        // The function counts half: 0-10 is 0-5 points. A never performed activity is not answered.
        foreach (array_merge($specific, $usual) as $index => $text) {
            $number = $index + 6;
            $question = ['section' => $sections[$number] ?? null, 'optional' => true] + self::zeroToTen($number, $text, self::DIFFICULTY);
            foreach ($question['options'] as $value => $option) {
                $question['options'][$value]['score'] = (int) $value / 2;
            }
            $questions[] = $question;
        }

        $aesthetics = ['key' => 'aesthetics', 'number' => null, 'optional' => true]
            + self::zeroToTen(0, 'Durante la scorsa settimana, quanto è rimasto insoddisfatto dell’aspetto estetico della sua mano o polso?', "0 = non insoddisfatto\n10 = completamente insoddisfatto");
        foreach ($aesthetics['options'] as $value => $option) {
            $aesthetics['options'][$value]['score'] = 0;
        }

        return [
            ...$questions,
            ['optional' => true, 'section' => 'Aspetto estetico (opzionale)']
                + self::detail('importance', 'Quanto è importante l’aspetto estetico del suo polso o mano?', ['molto' => 'Molto', 'abbastanza' => 'Abbastanza', 'per_nulla' => 'Per nulla']),
            $aesthetics,
            self::text('comments', 'Commenti'),
        ];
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
        return 'Dolore (0-50) + metà della Funzione (0-50) = 0-100: quanto più il punteggio totale si avvicina a zero, migliore è lo stato della mano (0 = ottimo stato di salute, 100 = pessimo stato di salute). '
            .'L’aspetto estetico non entra nel punteggio.';
    }

    public static function scoreReading(): ?string
    {
        return 'Da 0 a 100, più basso è meglio. Minima variazione clinicamente rilevante (MCID): circa 11,5 punti nelle fratture del radio distale (Walenkamp et al. 2015).';
    }
}
