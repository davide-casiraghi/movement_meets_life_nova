<?php

namespace App\Scales;

use App\Models\Scales\WomacResult;

/**
 * WOMAC (Western Ontario and McMaster Universities Osteoarthritis Index, scala Likert), Italian
 * version (Salaffi F, Leardini G, Canesi B, Osteoarthritis Cartilage 2003;11:551-60). 24
 * questions from 0 (nessuno) to 4 (estrema): dolore 1-5 (0-20), rigidità 6-7 (0-8),
 * difficoltà nelle attività fisiche 8-24 (0-68); total 0-96 (higher: worse).
 */
class Womac extends Scale
{
    private const LEVELS = ['Nessuno', 'Leggero', 'Moderato', 'Forte', 'Estrema'];

    private const POINTS = [0, 1, 2, 3, 4];

    public static function key(): string
    {
        return 'womac';
    }

    public static function name(): string
    {
        return 'WOMAC (Western Ontario and McMaster Universities Osteoarthritis Index)';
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
        return 'Dolore, rigidità e funzione nell’artrosi di anca e ginocchio';
    }

    public static function population(): string
    {
        return 'Artrosi (OA) di anca e ginocchio';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5-10 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario per l\'artrosi di anca e ginocchio: valuta dolore, rigidità e funzione fisica nella vita quotidiana con 24 domande.'
            ."\n\n".'Punteggio per sezione e totale da 0 a 96: più è alto, peggiore è la condizione. Adatto alla valutazione e al follow-up dell\'artrosi, anche prima e dopo la protesi.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return WomacResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function questions(): array
    {
        $answer = 'Per favore, indichi le Sue risposte collocando una X in una delle caselle.';
        $pain = 'SEZIONE A: DOLORE. Pensi al dolore imputabile all’artrosi accusato in corrispondenza del Suo ginocchio durante le ultime 48 ore. '.$answer.' Domanda: che intensità di dolore prova...';
        $stiffness = 'SEZIONE B: RIGIDITÀ. Pensi alla rigidità (non al dolore) imputabile all’artrosi accusata in corrispondenza del Suo ginocchio durante le ultime 48 ore. '
            .'La rigidità è una sensazione di riduzione della facilità di movimento dell’articolazione. '.$answer;
        $function = 'SEZIONE C: DIFFICOLTÀ NELLA CONDUZIONE DELLE NORMALI ATTIVITÀ FISICHE. Pensi alla difficoltà che ha riscontrato nella conduzione delle seguenti attività fisiche quotidiane '
            .'imputabili all’artrosi accusata in corrispondenza del Suo ginocchio durante le ultime 48 ore. Con ciò intendiamo la Sua capacità di muoversi e prendersi cura di se stesso. '
            .$answer.' Domanda: Che intensità di dolore prova nel...';

        $texts = [
            1 => ['Camminando su una superficie piana?', $pain],
            2 => ['Salendo o scendendo le scale?', null],
            3 => ['A letto, durante il sonno notturno? (interferisce con il sonno)', null],
            4 => ['Da seduto o in posizione supina?', null],
            5 => ['Stando in piedi, in posizione eretta?', null],
            6 => ['Quanto è intensa la Sua rigidità subito dopo il risveglio al mattino?', $stiffness],
            7 => ['Quanto è intensa la Sua rigidità dopo essere stato seduto, sdraiato oppure dopo aver riposato, più tardi nel corso della giornata?', null],
            8 => ['Scendere le scale?', $function],
            9 => ['Salire le scale?', null],
            10 => ['Alzarsi da seduto?', null],
            11 => ['Stare in piedi?', null],
            12 => ['Piegarsi verso il pavimento (per raccogliere un oggetto)?', null],
            13 => ['Camminare su una superficie piana?', null],
            14 => ['Entrare ed uscire da una autovettura o salire e scendere da un autobus?', null],
            15 => ['Andare a far spese?', null],
            16 => ['Mettersi i calzini o le calze?', null],
            17 => ['Alzarsi dal letto?', null],
            18 => ['Togliersi i calzini o le calze?', null],
            19 => ['Stare sdraiato a letto?', null],
            20 => ['Entrare ed uscire dalla vasca da bagno', null],
            21 => ['Stare seduto?', null],
            22 => ['Sedersi o alzarsi dal water?', null],
            23 => ['Fare lavori domestici pesanti?', null],
            24 => ['Fare lavori domestici leggeri?', null],
        ];

        return array_values(array_map(fn (int $number, array $text) => self::coded($number, $text[0], self::LEVELS, self::POINTS, $text[1]), array_keys($texts), $texts));
    }

    public static function showTotal(): bool
    {
        return true;
    }

    public static function domains(): array
    {
        return [
            'pain' => ['label' => 'Dolore (1-5)', 'items' => ['q1', 'q2', 'q3', 'q4', 'q5'], 'sum' => true],
            'stiffness' => ['label' => 'Rigidità (6-7)', 'items' => ['q6', 'q7'], 'sum' => true],
            'function' => ['label' => 'Difficoltà nelle attività fisiche (8-24)', 'items' => array_map(fn (int $n) => 'q'.$n, range(8, 24)), 'sum' => true],
        ];
    }

    public static function domainsNote(): ?string
    {
        return 'Ogni risposta da 0 (nessuno) a 4 (estrema): più alto è il punteggio, maggiori sono dolore, rigidità e limitazioni.';
    }

    public static function scoreReading(): ?string
    {
        return 'Più basso è meglio (dolore 0-20, rigidità 0-8, funzione 0-68). La minima variazione clinicamente rilevante cambia molto tra gli studi: come riferimento, un miglioramento di circa il 20-26% rispetto all’inizio (Tubach et al. 2005). Confronta il punteggio nel tempo.';
    }
}
