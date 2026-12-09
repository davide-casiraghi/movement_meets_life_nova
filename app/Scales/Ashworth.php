<?php

namespace App\Scales;

use App\Models\Scales\AshworthResult;

/**
 * Modified Ashworth Scale (Bohannon RW, Smith MB, Phys Ther 1987), from the Italian form of the
 * studio ("Scala della spasticità di Ashworth modificata secondo Bohannon e Smith"). Observed by
 * the physiotherapist: 5 muscle groups of the upper limb (q1-q5) and 3 movements of the lower
 * limb (q6-q8, numbered 1-3 as on the form), each graded 0, 1, 1+, 2, 3 or 4. A total for each
 * limb, as on the form; 1+ counts 1.5 points. Every item is optional (one limb only).
 */
class Ashworth extends Scale
{
    /** The grades of the form, with their points (1+ = 1.5). */
    private const GRADES = [
        ['0 – Nessun aumento del tono muscolare.', 0],
        ['1 – Lieve aumento del tono muscolare manifestato da una reazione di presa e rilascio o da resistenza minimale negli ultimi gradi dell’escursione articolare, quando la/le parte/i interessata/e viene/vengono portata/e in flessione o estensione.', 1],
        ['1+ – Lieve aumento del tono muscolare manifestato da una reazione di presa seguita da resistenza minimale nella parte residua (meno della metà) del ROM.', 1.5],
        ['2 – Incremento del tono muscolare più marcato per la maggior parte del ROM, ma la/le parte/i interessata/e viene/vengono mossa/e facilmente.', 2],
        ['3 – Considerevole incremento del tono muscolare, movimento passivo difficoltoso.', 3],
        ['4 – Parte/i interessata/e rigida/e in flessione o estensione.', 4],
    ];

    /** [muscle group or movement, how to test it]. */
    private const UPPER = [
        ['Gran Pettorale', 'Abduzione ed extrarotazione della spalla.'],
        ['Bicipite brachiale', 'Estensione del gomito esercitando una pressione sull’estremo distale dell’avambraccio.'],
        ['Flessori del carpo', 'Estensione del polso esercitando una pressione sulle eminenze tenar ed ipotenar.'],
        ['Flessori profondi delle dita', 'Bloccando le falangi intermedie estendere le falangi distali (dito per dito).'],
        ['Flessori superficiali delle dita', 'Fissare l’articolazione metacarpofalangea ed il polso in posizione neutra, pressione sulla faccia palmare della falange intermedia.'],
    ];

    private const LOWER = [
        'Flessione dorsale dell’articolazione tibiotarsica',
        'Flessione di ginocchio',
        'Flessione d’anca',
    ];

    public static function key(): string
    {
        return 'mas';
    }

    public static function name(): string
    {
        return 'Scala di Ashworth modificata (MAS)';
    }

    public static function category(): string
    {
        return 'Neurologia';
    }

    public static function subcategory(): string
    {
        return 'Tono e spasticità';
    }

    public static function assesses(): string
    {
        return 'Spasticità: resistenza al movimento passivo dei gruppi muscolari';
    }

    public static function population(): string
    {
        return 'Ictus, sclerosi multipla, lesione midollare, paralisi cerebrale e altre patologie neurologiche con spasticità';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5-10 minuti';
    }

    public static function description(): ?string
    {
        return 'Test osservazionale della spasticità: il terapista muove passivamente il segmento e gradua la resistenza che incontra, da 0 (nessun aumento del tono) a 4 (parte rigida). Rispetto alla scala di Ashworth originale, la versione di Bohannon e Smith aggiunge il grado 1+, per distinguere meglio gli aumenti di tono lievi.'
            ."\n\n".'Arto superiore: gran pettorale, bicipite brachiale, flessori del carpo, flessori profondi e superficiali delle dita. Arto inferiore: flessione dorsale della tibiotarsica, flessione di ginocchio e flessione d’anca. Per ogni arto c’è il totale dei gradi; il grado 1+ vale 1,5 punti.'
            ."\n\n".'Le valutazioni a confronto vanno eseguite con il paziente sempre nella stessa posizione (sempre supina oppure sempre seduta), perché la posizione può condizionare il grado di ipertono rilevato.'
            ."\n\n".'Originale: Bohannon e Smith, Phys Ther 1987.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return AshworthResult::class;
    }

    public static function therapistOnly(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Le valutazioni a confronto devono essere eseguite con il paziente nella stessa posizione del corpo (sempre in posizione supina oppure sempre in posizione seduta), perché può condizionare il grado d’ipertono rilevato.';
    }

    public static function questions(): array
    {
        $grade = fn (int $number, string $text, ?string $section) => self::coded($number, $text, array_column(self::GRADES, 0), array_column(self::GRADES, 1), $section, optional: true);

        $questions = [];
        foreach (self::UPPER as $index => [$muscle, $test]) {
            $questions[] = ['code' => (string) ($index + 1), 'hint' => $test] + $grade($index + 1, $muscle, $index === 0 ? 'Arto superiore' : null);
        }
        foreach (self::LOWER as $index => $movement) {
            $questions[] = ['code' => (string) ($index + 1)] + $grade($index + 6, $movement, $index === 0 ? 'Arto inferiore' : null);
        }

        return $questions;
    }

    public static function domains(): array
    {
        return [
            'upper' => ['label' => 'Totale arto superiore', 'items' => ['q1', 'q2', 'q3', 'q4', 'q5'], 'sum' => true, 'min' => 5],
            'lower' => ['label' => 'Totale arto inferiore', 'items' => ['q6', 'q7', 'q8'], 'sum' => true, 'min' => 3],
        ];
    }

    public static function domainsNote(): ?string
    {
        return 'Somma dei gradi di ogni arto (il grado 1+ vale 1,5): arto superiore da 0 a 20, arto inferiore da 0 a 12; più alto = spasticità maggiore. '
            .'Il totale compare solo quando tutti i distretti di quell’arto sono valutati.';
    }

    public static function therapistNote(): ?string
    {
        return 'Il modulo non dice quanto vale il grado 1+ nei totali: qui vale 1,5 punti, così gli altri gradi mantengono il loro valore. In letteratura si usa anche la ricodifica 0, 1, 2, 3, 4, 5 (1+ = 2, 2 = 3 e così via): confronta i totali con cautela.';
    }

    public static function scoreReading(): ?string
    {
        return 'Più alto = spasticità maggiore. Per la MAS non esistono fasce di gravità del punteggio sommato né una minima variazione clinicamente rilevante: si legge distretto per distretto, confrontando i gradi nel tempo.';
    }
}
