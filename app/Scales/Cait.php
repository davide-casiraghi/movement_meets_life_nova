<?php

namespace App\Scales;

use App\Models\Scales\CaitResult;

/**
 * Cumberland Ankle Instability Tool, Italian version CAIT-I (Contri A et al., The Foot 2023,
 * Appendix A; original: Hiller CE et al., Arch Phys Med Rehabil 2006). The same 9 questions for
 * the left ankle (q1-q9) and the right ankle (q10-q18), shown with their numbers 1-9; each
 * ankle 0-30 (30: best, lower: more instability). No total.
 */
class Cait extends Scale
{
    private const ITEMS = [
        ['Provo dolore alla caviglia', [
            ['Mai', 5], ['Quando faccio sport', 4], ['Quando corro su superfici irregolari', 3],
            ['Quando corro su superfici piane', 2], ['Quando cammino su superfici irregolari', 1], ['Quando cammino su superfici piane', 0],
        ]],
        ['Percepisco la caviglia INSTABILE', [
            ['Mai', 4], ['A volte quando faccio sport (ma non sempre)', 3], ['Tutte le volte che faccio sport', 2],
            ['A volte durante le attività quotidiane', 1], ['Frequentemente durante le attività quotidiane', 0],
        ]],
        ['Quando faccio BRUSCHI cambi di direzione, percepisco la caviglia INSTABILE', [
            ['Mai', 3], ['A volte quando corro', 2], ['Spesso quando corro', 1], ['Quando cammino', 0],
        ]],
        ['Quando scendo le scale, percepisco la caviglia INSTABILE', [
            ['Mai', 3], ['Se scendo rapidamente', 2], ['A volte', 1], ['Sempre', 0],
        ]],
        ['Quando sto in piedi su UNA SOLA gamba, percepisco la caviglia INSTABILE', [
            ['Mai', 2], ['Se poggio sull’avampiede', 1], ['Se poggio su tutta la pianta del piede', 0],
        ]],
        ['Percepisco la caviglia INSTABILE', [
            ['Mai', 3], ['Quando saltello da una parte all’altra', 2], ['Quando saltello sul posto', 1], ['Quando salto in generale', 0],
        ]],
        ['Percepisco la caviglia INSTABILE', [
            ['Mai', 4], ['Quando corro su superfici irregolari', 3], ['Quando corro a velocità moderata su superfici irregolari', 2],
            ['Quando cammino su superfici irregolari', 1], ['Quando cammino su superfici piane', 0],
        ]],
        ['GENERALMENTE, quando sento che mi si gira la caviglia, riesco a evitare che succeda', [
            ['Subito', 3], ['Spesso', 2], ['A volte', 1], ['Mai', 0], ['Non mi si è mai girata la caviglia', 3],
        ]],
        ['Dopo una COMUNE distorsione, la mia caviglia torna “normale”', [
            ['Quasi immediatamente', 3], ['In meno di un giorno', 2], ['Dopo 1–2 giorni', 1], ['Dopo più di 2 giorni', 0], ['Non mi si è mai girata la caviglia', 3],
        ]],
    ];

    private const SIDES = ['left' => ['SINISTRA', 0], 'right' => ['DESTRA', 9]];

    public static function key(): string
    {
        return 'cait';
    }

    public static function name(): string
    {
        return 'Cumberland Ankle Instability Tool (CAIT)';
    }

    public static function category(): string
    {
        return 'Arto inferiore';
    }

    public static function subcategory(): string
    {
        return 'Caviglia e piede';
    }

    public static function assesses(): string
    {
        return 'Presenza e gravità dell’instabilità cronica di caviglia';
    }

    public static function population(): string
    {
        return 'Distorsioni di caviglia e instabilità cronica di caviglia (CAI)';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 2-3 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario breve (9 domande) sulla percezione di instabilità della caviglia: dolore, sensazione di caviglia instabile nelle attività quotidiane, nei cambi di direzione, nelle scale, in appoggio monopodalico e nei salti, capacità di evitare il cedimento e tempo di recupero dopo una distorsione. È raccomandato dall’International Ankle Consortium per identificare l’instabilità cronica di caviglia.'
            ."\n\n".'Si compila per entrambe le caviglie: ognuna ha un punteggio da 0 a 30 (30 = nessuna instabilità; più basso = instabilità più grave). Nella versione italiana un punteggio ≤ 24,75 indica instabilità cronica di caviglia.'
            ."\n\n".'Versione italiana CAIT-I: Contri et al., The Foot 2023. Originale: Hiller et al., Arch Phys Med Rehabil 2006.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return CaitResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Per OGNI domanda, seleziona UNA SOLA affermazione, quella che MEGLIO descrive le tue caviglie.'
            ."\n\n".'Rispondi prima per la caviglia SINISTRA e poi per la caviglia DESTRA.';
    }

    public static function questions(): array
    {
        $questions = [];
        foreach (self::SIDES as [$side, $offset]) {
            foreach (self::ITEMS as $index => [$text, $options]) {
                $questions[] = ['code' => (string) ($index + 1)] + self::coded(
                    $offset + $index + 1,
                    $text,
                    array_column($options, 0),
                    array_column($options, 1),
                    $index === 0 ? 'Caviglia '.$side : null,
                );
            }
        }

        return $questions;
    }

    public static function domains(): array
    {
        return [
            'left' => ['label' => 'Caviglia sinistra', 'items' => array_map(fn (int $n) => 'q'.$n, range(1, 9)), 'sum' => true, 'min' => 9],
            'right' => ['label' => 'Caviglia destra', 'items' => array_map(fn (int $n) => 'q'.$n, range(10, 18)), 'sum' => true, 'min' => 9],
        ];
    }

    public static function domainsNote(): ?string
    {
        return 'Ogni caviglia da 0 a 30: 30 = nessuna instabilità, più basso = instabilità più grave. '
            .'Cut-off della versione italiana: ≤ 24,75 indica instabilità cronica di caviglia (originale inglese: ≤ 27,5, poi ricalibrato a 25).';
    }

    /** The cut-off of the Italian version (≤ 24,75, Contri et al. 2023), for each ankle (one band highlighted for each). */
    public static function interpretations(): array
    {
        return [
            ['min' => 0, 'max' => 24.75, 'on' => 'left', 'group' => 'left', 'label' => 'Caviglia sinistra da 0 a 24: instabilità cronica',
                'text' => 'Sotto il cut-off della versione italiana (≤ 24,75): instabilità cronica di caviglia.'],
            ['min' => 24.76, 'max' => 30, 'on' => 'left', 'group' => 'left', 'label' => 'Caviglia sinistra da 25 a 30: nessuna instabilità',
                'text' => 'Sopra il cut-off: nessuna instabilità cronica di caviglia.'],
            ['min' => 0, 'max' => 24.75, 'on' => 'right', 'group' => 'right', 'label' => 'Caviglia destra da 0 a 24: instabilità cronica',
                'text' => 'Sotto il cut-off della versione italiana (≤ 24,75): instabilità cronica di caviglia.'],
            ['min' => 24.76, 'max' => 30, 'on' => 'right', 'group' => 'right', 'label' => 'Caviglia destra da 25 a 30: nessuna instabilità',
                'text' => 'Sopra il cut-off: nessuna instabilità cronica di caviglia.'],
        ];
    }

    public static function scoreReading(): ?string
    {
        return 'Più alto è meglio (30 = nessuna instabilità). Minima variazione rilevabile per il singolo paziente: circa 8-9 punti.';
    }
}
