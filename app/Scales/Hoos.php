<?php

namespace App\Scales;

use App\Models\Scales\HoosResult;

/**
 * Hip disability and Osteoarthritis Outcome Score (HOOS), Italian version LK 2.0, March 2017.
 * 40 questions in five subscales (Sintomi, Dolore, Attività quotidiane, Sport e tempo libero,
 * Qualità della vita), with their codes (S1, P1, A1, SP1, Q1). Every answer is 0 (the first,
 * no problems) to 4; a subscale is 100 - mean x 25, from 0 (extreme problems) to 100
 * (no problems), with at most two answers missing. No total.
 */
class Hoos extends Scale
{
    /** 100 - answer x 25: their mean is the HOOS score of the subscale. */
    private const POINTS = [100, 75, 50, 25, 0];

    private const SEVERITY = ['Nessuna', 'Lieve', 'Moderata', 'Grave', 'Estrema'];

    private const FREQUENCY = ['Mai', 'Mensilmente', 'Settimanalmente', 'Quotidianamente', 'Sempre'];

    private const AMOUNT = ['Per niente', 'Poco', 'In parte', 'Molto', 'Moltissimo'];

    private const SUBSCALES = [
        'symptoms' => ['Sintomi', ['S1', 'S2', 'S3', 'S4', 'S5']],
        'pain' => ['Dolore', ['P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7', 'P8', 'P9', 'P10']],
        'adl' => ['Attività quotidiane', ['A1', 'A2', 'A3', 'A4', 'A5', 'A6', 'A7', 'A8', 'A9', 'A10', 'A11', 'A12', 'A13', 'A14', 'A15', 'A16', 'A17']],
        'sport' => ['Sport e tempo libero', ['SP1', 'SP2', 'SP3', 'SP4']],
        'qol' => ['Qualità della vita', ['Q1', 'Q2', 'Q3', 'Q4']],
    ];

    public static function key(): string
    {
        return 'hoos';
    }

    public static function name(): string
    {
        return 'Hip disability and Osteoarthritis Outcome Score (HOOS)';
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
        return 'Sintomi, dolore, ADL, sport e qualità della vita (anca)';
    }

    public static function population(): string
    {
        return 'Disturbi dell’anca e artrosi (OA) dell’anca';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 10 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario per i problemi dell’anca, dal giovane attivo con dolore o lesioni dell’anca alla persona con artrosi o protesi. È la versione per l’anca del KOOS: contiene le domande del WOMAC e aggiunge sport, tempo libero e qualità della vita.'
            ."\n\n".'Cinque sottoscale da 0 a 100 (100 = nessun problema): sintomi, dolore, attività quotidiane, sport e tempo libero, qualità della vita. Non c\'è un punteggio totale.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return HoosResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Questo questionario è stato predisposto per conoscere il Suo parere sullo stato della Sua anca. Queste informazioni possono aiutarci a comprendere cosa Lei pensa del Suo disturbo e quanto Lei sia in grado di compiere le comuni attività della vita quotidiana.'
            ."\n\n".'Risponda a ciascuna domanda selezionando la risposta corrispondente (solo una risposta per ciascuna domanda). Se nessuna delle risposte dovesse sembrarLe appropriata, scelga quella che più si avvicina alla Sua situazione.';
    }

    public static function questions(): array
    {
        $items = [
            ['S1', 'Scrosci, scatti o altri tipi di rumore', ['Mai', 'Raramente', 'Qualche volta', 'Spesso', 'Sempre'],
                'Sintomi. Le domande che seguono riguardano i sintomi e le difficoltà che ha provato all’anca nel corso dell’ultima settimana.'],
            ['S2', 'Difficoltà nel divaricare al massimo le gambe', self::SEVERITY],
            ['S3', 'Difficoltà a fare passi lunghi mentre cammina', self::SEVERITY],
            ['S4', 'Quanto intensa è la rigidità della sua anca subito dopo il risveglio al mattino?', self::SEVERITY,
                'Rigidità. Le domande che seguono riguardano il grado di rigidità che ha provato all’anca nel corso dell’ultima settimana. La rigidità è una sensazione di limitazione o minore facilità nel muovere l’anca.'],
            ['S5', 'Quanto intensa è la rigidità della sua anca dopo essere stato seduto, disteso o aver riposato nel corso della giornata?', self::SEVERITY],
            ['P1', 'Quanto frequentemente le fa male l’anca?', self::FREQUENCY, 'Dolore'],
            ['P2', 'Estendere completamente l’anca', self::SEVERITY, 'Quale è stata l’intensità del dolore che ha provato all’anca nell’ultima settimana durante le seguenti attività?'],
            ['P3', 'Flettere completamente l’anca', self::SEVERITY],
            ['P4', 'Camminare su una superficie piana', self::SEVERITY],
            ['P5', 'Salire o scendere le scale', self::SEVERITY],
            ['P6', 'Di notte, a letto', self::SEVERITY],
            ['P7', 'Stare seduto o sdraiato', self::SEVERITY],
            ['P8', 'Stare in piedi in posizione eretta', self::SEVERITY],
            ['P9', 'Camminare su una superficie rigida (asfalto, cemento, ecc.)', self::SEVERITY],
            ['P10', 'Camminare su una superficie irregolare', self::SEVERITY],
            ['A1', 'Scendere le scale', self::SEVERITY,
                'Funzione, attività della vita quotidiana. Le domande che seguono riguardano le sue capacità funzionali, in particolare la sua abilità nel muoversi e prendersi cura di sé. Per ciascuna delle seguenti attività indichi per favore il grado di difficoltà provato nell’ultima settimana a causa dei problemi all’anca.'],
            ['A2', 'Salire le scale', self::SEVERITY],
            ['A3', 'Alzarsi da seduto', self::SEVERITY],
            ['A4', 'Stare in piedi', self::SEVERITY],
            ['A5', 'Piegarsi verso il pavimento/raccogliere un oggetto', self::SEVERITY],
            ['A6', 'Camminare su una superficie piana', self::SEVERITY],
            ['A7', 'Salire e/o scendere da un’automobile', self::SEVERITY],
            ['A8', 'Andare a fare spese', self::SEVERITY],
            ['A9', 'Mettersi i calzini o le calze', self::SEVERITY],
            ['A10', 'Alzarsi dal letto', self::SEVERITY],
            ['A11', 'Togliersi i calzini o le calze', self::SEVERITY],
            ['A12', 'Stare sdraiato a letto (girarsi tenendo ferma l’anca)', self::SEVERITY],
            ['A13', 'Entrare e/o uscire dalla vasca da bagno/doccia', self::SEVERITY],
            ['A14', 'Stare seduto', self::SEVERITY],
            ['A15', 'Sedersi e/o alzarsi dal water', self::SEVERITY],
            ['A16', 'Fare lavori domestici pesanti (spostare scatole pesanti, lavare pavimenti, ecc.)', self::SEVERITY],
            ['A17', 'Fare lavori domestici leggeri (cucinare, spolverare, ecc.)', self::SEVERITY],
            ['SP1', 'Accovacciarsi', self::SEVERITY,
                'Funzione fisica, attività sportive e del tempo libero. Le domande che seguono riguardano le sue capacità funzionali quando svolge attività che richiedono un impegno maggiore. Faccia riferimento al grado di difficoltà provato a causa dell’anca nell’ultima settimana.'],
            ['SP2', 'Correre', self::SEVERITY],
            ['SP3', 'Girarsi facendo perno sulla gamba', self::SEVERITY],
            ['SP4', 'Camminare su una superficie irregolare', self::SEVERITY],
            ['Q1', 'Con quale frequenza si rende conto del suo problema all’anca?', self::FREQUENCY, 'Qualità della vita'],
            ['Q2', 'Ha modificato il Suo stile di vita per evitare attività potenzialmente dannose per la Sua anca?', self::AMOUNT],
            ['Q3', 'Quanto è preoccupato dalla mancanza di sicurezza della sua anca?', self::AMOUNT],
            ['Q4', 'In generale, quanto è in difficoltà a causa della sua anca?', self::AMOUNT],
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
        return 'Ogni sottoscala da 0 (problemi estremi) a 100 (nessun problema): 100 − media delle risposte (da 0 a 4) × 25. Si calcola con al massimo 2 risposte mancanti; l’HOOS non ha un punteggio totale.';
    }

    public static function scoreReading(): ?string
    {
        return 'Ogni sottoscala da 0 a 100, più alto è meglio. Una minima variazione clinicamente rilevante specifica dell’HOOS non è stabilita in modo univoco: confronta ogni sottoscala nel tempo.';
    }
}
