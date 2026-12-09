<?php

namespace App\Scales;

use App\Models\Scales\KoosResult;

/**
 * Knee injury and Osteoarthritis Outcome Score (KOOS), Italian version LK 2.0 (Monticone M et al.,
 * Osteoarthritis Cartilage 2012). 42 questions in five subscales (Sintomi, Dolore, Attività
 * quotidiane, Sport e attività ricreative, Qualità di vita), with their codes (S1, P1, A1, SP1, Q1).
 * Every answer is 0 (the first, no problems) to 4; a subscale is 100 - mean x 25, from
 * 0 (extreme problems) to 100 (no problems), with at most two answers missing. No total.
 */
class Koos extends Scale
{
    /** 100 - answer x 25: their mean is the KOOS score of the subscale. */
    private const POINTS = [100, 75, 50, 25, 0];

    private const OFTEN = ['Mai', 'Raramente', 'Qualche volta', 'Spesso', 'Sempre'];

    private const CAN = ['Sempre', 'Spesso', 'Qualche volta', 'Raramente', 'Mai'];

    private const STIFFNESS = ['Nessuna', 'Lieve', 'Di media intensità', 'Severa', 'Grave'];

    private const PAIN = ['Nessuno', 'Lieve', 'Di media intensità', 'Severo', 'Insopportabile'];

    private const FREQUENCY = ['Mai', '1 volta al mese', '1 volta alla settimana', 'Ogni giorno', 'Sempre'];

    private const DIFFICULTY = ['Nessuno', 'Lieve', 'Medio', 'Intenso', 'Molto intenso'];

    private const SUBSCALES = [
        'symptoms' => ['Sintomi', ['S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7']],
        'pain' => ['Dolore', ['P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7', 'P8', 'P9']],
        'adl' => ['Attività quotidiane', ['A1', 'A2', 'A3', 'A4', 'A5', 'A6', 'A7', 'A8', 'A9', 'A10', 'A11', 'A12', 'A13', 'A14', 'A15', 'A16', 'A17']],
        'sport' => ['Sport e attività ricreative', ['SP1', 'SP2', 'SP3', 'SP4', 'SP5']],
        'qol' => ['Qualità di vita', ['Q1', 'Q2', 'Q3', 'Q4']],
    ];

    public static function key(): string
    {
        return 'koos';
    }

    public static function name(): string
    {
        return 'Knee injury and Osteoarthritis Outcome Score (KOOS)';
    }

    public static function category(): string
    {
        return 'Arto inferiore';
    }

    public static function subcategory(): string
    {
        return 'Ginocchio';
    }

    public static function assesses(): string
    {
        return 'Sintomi, dolore, ADL, sport e qualità di vita (ginocchio)';
    }

    public static function population(): string
    {
        return 'Lesioni del ginocchio e artrosi (OA) del ginocchio';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 10 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario per i problemi del ginocchio, dal giovane sportivo con lesioni (legamento crociato, menisco, cartilagine) alla persona con artrosi. Contiene le domande del WOMAC e aggiunge sport e qualità di vita.'
            ."\n\n".'Cinque sottoscale da 0 a 100 (100 = nessun problema): sintomi, dolore, attività quotidiane, sport e attività ricreative, qualità di vita. Non c\'è un punteggio totale.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return KoosResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Il presente questionario ha lo scopo di raccogliere informazioni in merito al suo punto di vista circa i problemi del suo ginocchio. '
            .'Queste informazioni ci aiuteranno a conoscere la salute del suo ginocchio e il livello con cui è in grado di svolgere le normali attività quotidiane. '
            .'Per cortesia, risponda ad ogni domanda barrando la casella più appropriata (una sola casella per ciascuna domanda). '
            .'Se è indeciso sulla risposta da scegliere, fornisca la migliore risposta possibile.';
    }

    public static function questions(): array
    {
        $difficulty = 'indichi il grado di difficoltà incontrato durante la scorsa settimana a causa del suo ginocchio.';
        $items = [
            ['S1', 'Il suo ginocchio tende a gonfiarsi?', self::OFTEN, 'Sintomi. Risponda alle seguenti domande ripensando ai sintomi avvertiti durante la scorsa settimana.'],
            ['S2', 'Avverte crepitii, schiocchi o altri rumori quando muove il ginocchio?', self::OFTEN],
            ['S3', 'Il suo ginocchio si blocca o si arresta quando si muove?', self::OFTEN],
            ['S4', 'Riesce ad estendere il ginocchio completamente?', self::CAN],
            ['S5', 'Riesce a piegare il ginocchio completamente?', self::CAN],
            ['S6', 'Qual è la rigidità del suo ginocchio, appena svegliato la mattina?', self::STIFFNESS,
                'Rigidità. Le seguenti domande riguardano il grado di rigidità articolare che ha provato durante la scorsa settimana. La rigidità è una sensazione di limitazione e di rallentamento nella naturalezza con cui normalmente utilizza il suo ginocchio.'],
            ['S7', 'Qual è la rigidità del suo ginocchio quando è seduto, sdraiato o a riposo, nel corso della giornata?', self::STIFFNESS],
            ['P1', 'Con quale frequenza ha dolore al ginocchio?', self::FREQUENCY, 'Dolore'],
            ['P2', 'Torcere/fare perno sul ginocchio', self::PAIN, 'Quanto dolore ha avuto la scorsa settimana durante le seguenti attività?'],
            ['P3', 'Estendere completamente il ginocchio', self::PAIN],
            ['P4', 'Flettere completamente il ginocchio', self::PAIN],
            ['P5', 'Camminare su superfici piane', self::PAIN],
            ['P6', 'Salire o scendere le scale', self::PAIN],
            ['P7', 'La notte, stando a letto', self::PAIN],
            ['P8', 'Rimanere seduto o sdraiato', self::PAIN],
            ['P9', 'Rimanere in posizione eretta', self::PAIN],
            ['A1', 'Scendere le scale', self::DIFFICULTY,
                'Funzionamento, attività quotidiane. Le seguenti domande riguardano le sue capacità fisiche. Con questo termine intendiamo le abilità di spostarsi e di prendersi cura della propria persona. Per cortesia, per ognuna delle seguenti attività, '.$difficulty],
            ['A2', 'Salire le scale', self::DIFFICULTY],
            ['A3', 'Alzarsi da seduto', self::DIFFICULTY],
            ['A4', 'Stare in piedi', self::DIFFICULTY],
            ['A5', 'Flettersi verso il pavimento/raccogliere un oggetto da terra', self::DIFFICULTY],
            ['A6', 'Camminare su superfici piane', self::DIFFICULTY],
            ['A7', 'Salire/scendere dalla macchina', self::DIFFICULTY],
            ['A8', 'Fare spese o compere', self::DIFFICULTY],
            ['A9', 'Indossare le calze', self::DIFFICULTY],
            ['A10', 'Alzarsi dal letto', self::DIFFICULTY],
            ['A11', 'Sfilare le calze', self::DIFFICULTY],
            ['A12', 'Stendersi a letto (girandosi, conservando la posizione del ginocchio)', self::DIFFICULTY],
            ['A13', 'Entrare/uscire dalla vasca da bagno', self::DIFFICULTY],
            ['A14', 'Sedersi', self::DIFFICULTY],
            ['A15', 'Alzarsi/sedersi sul WC', self::DIFFICULTY],
            ['A16', 'Svolgere lavori domestici pesanti (spostare oggetti pesanti, lavare i pavimenti, etc.)', self::DIFFICULTY],
            ['A17', 'Svolgere lavori domestici leggeri (cucinare, spolverare, etc.)', self::DIFFICULTY],
            ['SP1', 'Accovacciarsi', self::DIFFICULTY,
                'Funzionamento, sport e attività ricreative. Le domande seguenti riguardano le sue capacità fisiche durante attività più impegnative. Per cortesia, risponda alle seguenti domande ripensando al grado di difficoltà incontrato durante la scorsa settimana a causa del suo ginocchio.'],
            ['SP2', 'Correre', self::DIFFICULTY],
            ['SP3', 'Saltare', self::DIFFICULTY],
            ['SP4', 'Torcere/fare perno sul ginocchio infortunato', self::DIFFICULTY],
            ['SP5', 'Inginocchiarsi', self::DIFFICULTY],
            ['Q1', 'Quanto spesso si accorge di avere problemi al ginocchio?', self::FREQUENCY, 'Qualità di vita'],
            ['Q2', 'Ha modificato il suo stile di vita al fine di evitare attività potenzialmente dannose per il suo ginocchio?', ['No, per nulla', 'Un poco', 'Parzialmente', 'Molto', 'Del tutto']],
            ['Q3', 'Quanto è preoccupato a causa della mancanza di sicurezza del suo ginocchio?', ['Per nulla', 'Un poco', 'Parzialmente', 'Molto', 'Del tutto']],
            ['Q4', 'In generale, i problemi del suo ginocchio quanta difficoltà creano?', ['Nessuna', 'Lieve', 'Media', 'Elevata', 'Estrema']],
        ];

        return array_map(fn (array $item, int $index) => ['key' => strtolower($item[0]), 'code' => $item[0]]
            + self::coded($index + 1, $item[1], $item[2], self::POINTS, $item[3] ?? null), $items, array_keys($items));
    }

    public static function domains(): array
    {
        return array_map(fn (array $subscale) => [
            'label' => $subscale[0].' ('.$subscale[1][0].'-'.end($subscale[1]).')',
            'items' => array_map('strtolower', $subscale[1]),
            // At most two answers missing.
            'min' => count($subscale[1]) - 2,
        ], self::SUBSCALES);
    }

    public static function domainsNote(): ?string
    {
        return 'Ogni sottoscala da 0 (problemi estremi) a 100 (nessun problema): 100 − media delle risposte (da 0 a 4) × 25. Si calcola con al massimo 2 risposte mancanti; il KOOS non ha un punteggio totale.';
    }

    public static function scoreReading(): ?string
    {
        return 'Ogni sottoscala da 0 a 100, più alto è meglio. Una variazione di 8-10 punti è considerata clinicamente rilevante (Roos e Lohmander 2003); studi più recenti nell’artrosi di ginocchio indicano 10-15 punti, secondo la sottoscala.';
    }
}
