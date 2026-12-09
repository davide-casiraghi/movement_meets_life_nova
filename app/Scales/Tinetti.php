<?php

namespace App\Scales;

use App\Models\Scales\TinettiResult;

/**
 * Tinetti Performance Oriented Mobility Assessment (POMA): scala di valutazione dell'equilibrio
 * e dell'andatura (Tinetti ME, J Am Geriatr Soc 1986), Italian form. Observed and scored by the
 * physiotherapist. Balance 1-9 (0-16; 8 in two parts, 8a and 8b) and gait 10-16 (0-12; 11 in four
 * parts, 11a-11d): total 0-28. Keys q1-q20 in the order of the form.
 */
class Tinetti extends Scale
{
    public static function key(): string
    {
        return 'tinetti';
    }

    public static function name(): string
    {
        return 'Scala di Tinetti (POMA)';
    }

    public static function category(): string
    {
        return 'Equilibrio e cadute';
    }

    public static function subcategory(): string
    {
        return 'Equilibrio';
    }

    public static function assesses(): string
    {
        return 'Equilibrio e andatura, rischio di caduta';
    }

    public static function population(): string
    {
        return 'Anziani, pazienti a rischio di caduta, patologie neurologiche';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 10 minuti';
    }

    public static function description(): ?string
    {
        return 'Test osservazionale dell’equilibrio e del cammino: il terapista osserva il paziente da seduto, nell’alzarsi, in piedi (anche a occhi chiusi e con una spinta), nel girarsi di 360° e nel sedersi, poi durante il cammino (inizio, lunghezza e altezza del passo, simmetria, continuità, traiettoria, tronco, base d’appoggio).'
            ."\n\n".'Equilibrio da 0 a 16, andatura da 0 a 12, totale da 0 a 28: più è basso, maggiore è il rischio di caduta. Richiede circa 10 minuti, una sedia senza braccioli e un percorso di qualche metro.'
            ."\n\n".'Originale: Tinetti, J Am Geriatr Soc 1986.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return TinettiResult::class;
    }

    public static function therapistOnly(): bool
    {
        return true;
    }

    public static function questions(): array
    {
        $items = [
            ['1', 'Equilibrio da seduto', ['si inclina o scivola dalla sedia', 'è stabile, sicuro'], [0, 1], 'EQUILIBRIO'],
            ['2', 'Alzarsi dalla sedia', ['è incapace senza aiuto', 'deve aiutarsi con le braccia', 'si alza senza aiutarsi con le braccia'], [0, 1, 2]],
            ['3', 'Tentativo di alzarsi', ['è incapace senza aiuto', 'capace ma richiede più di un tentativo', 'capace al primo tentativo'], [0, 1, 2]],
            ['4', 'Equilibrio stazione eretta', ['instabile (vacilla, muove i piedi, oscilla il tronco)', 'stabile grazie all’ausilio di un bastone o altri ausili', 'stabile senza ausili per il cammino'], [0, 1, 2]],
            ['5', 'Equilibrio stazione eretta prolungata', ['instabile (vacilla, muove i piedi, oscilla il tronco)', 'stabile ma a base larga (malleoli mediali dist. >10 cm)', 'stabile a base stretta senza supporti'], [0, 1, 2]],
            ['6', 'Romberg', ['instabile', 'stabile'], [0, 1]],
            ['7', 'Romberg sensibilizzato', ['incomincia a cadere', 'oscilla ma si riprende da solo', 'stabile'], [0, 1, 2]],
            ['8a', 'Girarsi di 360°: passi', ['a passi discontinui', 'a passi continui'], [0, 1]],
            ['8b', 'Girarsi di 360°: stabilità', ['instabile (si aggrappa, oscilla)', 'stabile'], [0, 1]],
            ['9', 'Sedersi', ['insicuro (sbaglia la distanza, cade sulla sedia)', 'usa le braccia o ha un movimento discontinuo', 'sicuro, movimenti continui'], [0, 1, 2]],
            ['10', 'Inizio della deambulazione (immediatamente dopo il via)', ['una certa esitazione o più tentativi', 'nessuna esitazione'], [0, 1], 'ANDATURA'],
            ['11a', 'Lunghezza ed altezza passo – Piede dx.: lunghezza', ['durante il passo il piede dx non supera il sx.', 'il piede dx. supera il sx.'], [0, 1]],
            ['11b', 'Lunghezza ed altezza passo – Piede dx.: altezza', ['il piede dx non si alza completamente dal pavimento', 'il piede dx. si alza completamente dal pavimento'], [0, 1]],
            ['11c', 'Lunghezza ed altezza passo – Piede sx.: lunghezza', ['durante il passo il piede sx non supera il dx.', 'il piede sx. supera il dx.'], [0, 1]],
            ['11d', 'Lunghezza ed altezza passo – Piede sx.: altezza', ['il piede sx non si alza completamente dal pavimento', 'il piede sx. si alza completamente dal pavimento'], [0, 1]],
            ['12', 'Simmetria del passo', ['il passo dx. e sx. non sembrano uguali', 'il passo dx. e sx. sembrano uguali'], [0, 1]],
            ['13', 'Continuità del passo', ['interrotto o discontinuo', 'continuo'], [0, 1]],
            ['14', 'Traiettoria', ['marcata deviazione', 'lieve o modesta deviazione o uso di ausili', 'assenza di deviazione o di uso di ausili'], [0, 1, 2]],
            ['15', 'Tronco', ['marcata oscillazione o uso di ausili', 'nessuna oscillazione, ma flessione di gambe, ginocchia, schiena, o allargamento delle braccia durante il cammino', 'nessuna oscillazione, flessione o uso di ausili'], [0, 1, 2]],
            ['16', 'Cammino', ['i talloni sono separati', 'i talloni quasi si toccano durante il cammino'], [0, 1]],
        ];

        return array_map(fn (array $item, int $index) => ['code' => $item[0]]
            + self::coded($index + 1, $item[1], $item[2], $item[3], $item[4] ?? null), $items, array_keys($items));
    }

    public static function domains(): array
    {
        return [
            'balance' => ['label' => 'Equilibrio (1-9)', 'items' => array_map(fn (int $n) => 'q'.$n, range(1, 10)), 'sum' => true],
            'gait' => ['label' => 'Andatura (10-16)', 'items' => array_map(fn (int $n) => 'q'.$n, range(11, 20)), 'sum' => true],
        ];
    }

    public static function showTotal(): bool
    {
        return true;
    }

    public static function totalNote(): ?string
    {
        return 'Punteggio equilibrio + andatura, da 0 a 28: più è basso, maggiore è il rischio di caduta.';
    }

    public static function interpretations(): array
    {
        return [
            ['min' => 0, 'max' => 18, 'label' => 'Da 0 a 18: rischio di caduta alto', 'text' => 'Equilibrio e andatura molto compromessi.'],
            ['min' => 19, 'max' => 23, 'label' => 'Da 19 a 23: rischio di caduta moderato', 'text' => 'Compromissione moderata di equilibrio e andatura.'],
            ['min' => 24, 'max' => 28, 'label' => 'Da 24 a 28: rischio di caduta basso', 'text' => 'Equilibrio e andatura poco o per nulla compromessi.'],
        ];
    }

    public static function therapistNote(): ?string
    {
        return 'Le domande 8 (girarsi di 360°) e 11 (lunghezza e altezza del passo) sono divise in parti, come nella scala originale di Tinetti: 8a passi (0-1) e 8b stabilità (0-1); 11a-11d lunghezza e altezza del passo del piede destro e sinistro (0-1 ciascuna). '
            .'Nel modulo italiano la domanda 8 era stampata con un’unica scala da 0 a 3, che avrebbe portato l’equilibrio a 17 invece di 16.'
            ."\n\n".'Le fasce di rischio (≤ 18 alto, 19-23 moderato, ≥ 24 basso) sono quelle più usate in letteratura, ma non sono nel modulo.';
    }

    public static function scoreReading(): ?string
    {
        return 'Più alto è meglio (28 = nessun problema di equilibrio e andatura). Minima variazione rilevabile: circa 4 punti negli anziani in struttura (Faber et al. 2006), 6 punti dopo un ictus (Canbek et al. 2013).';
    }
}
