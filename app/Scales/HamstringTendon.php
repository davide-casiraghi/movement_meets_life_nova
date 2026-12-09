<?php

namespace App\Scales;

use App\Models\Scales\HamstringTendonResult;

/**
 * VISA-H (Victorian Institute of Sport Assessment - Hamstring; Cacchio A, De Paulis F, Maffulli N,
 * Br J Sports Med 2014), unofficial Italian translation of the English questionnaire (no Italian
 * version received). 1-6 from 0 to 10, 7 from 0 to 10, 8 (A, B or C) up to 30: total 0-100
 * (100: no symptoms).
 */
class HamstringTendon extends Scale
{
    private const PAIN = "0 = dolore forte, intenso\n10 = nessun dolore";

    public static function key(): string
    {
        return 'visa_h';
    }

    public static function name(): string
    {
        return 'Valutazione Tendinopatia Prossimale degli Hamstring (VISA-H)';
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
        return 'Severità della tendinopatia inserzionale (prossimale) degli hamstring';
    }

    public static function population(): string
    {
        return 'Tendinopatia prossimale degli hamstring, soprattutto in sportivi';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario specifico per la tendinopatia prossimale degli hamstring, con la stessa struttura degli altri VISA: dolore nelle posizioni e nelle attività che caricano il tendine e partecipazione allo sport.'
            ."\n\n".'Punteggio da 0 a 100: 100 = nessun sintomo. La traduzione italiana non è ufficiale (vedi la nota per il terapista nell\'anteprima).'
            ."\n\n".'Originale: Cacchio et al., Br J Sports Med 2014.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return HamstringTendonResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'In questo questionario, il termine "dolore" si riferisce specificamente al dolore nella regione del gluteo.';
    }

    public static function therapistNote(): ?string
    {
        return 'Traduzione italiana NON ufficiale e non validata, fatta da Claude (l’assistente AI del gestionale) dal questionario inglese VISA-H (Cacchio et al., Br J Sports Med 2014), perché manca una versione italiana ufficiale. '
            .'Confronta i punteggi con cautela con quelli della letteratura. Domanda 8C: nel modulo inglese ricevuto i punti erano 0, 2, 5, 1, 1 (un errore evidente); '
            .'sono stati usati 0, 2, 5, 7, 10, come nella VISA-A, così il massimo resta 100.';
    }

    public static function questions(): array
    {
        $minutes = fn (array $labels, array $scores) => array_map(null, $scores, $labels);

        return [
            self::zeroToTen(1, 'Per quanti minuti riesce a stare seduto/a o a guidare l’auto senza dolore?', "0 = 0 minuti\n10 = 100 minuti"),
            self::zeroToTen(2, 'Quanto dolore ha durante o subito dopo lo stretching della parte posteriore della coscia/degli hamstring (tenendo il ginocchio esteso)?', self::PAIN),
            self::zeroToTen(3, 'Quanto dolore ha durante o subito dopo la corsa normale?', self::PAIN),
            self::zeroToTen(4, 'Quanto dolore ha durante o subito dopo uno scatto (sprint)?', self::PAIN),
            self::zeroToTen(5, 'Quanto dolore ha durante o subito dopo un affondo (lunge) a pieno carico?', self::PAIN),
            self::zeroToTen(6, 'Quanto dolore ha durante o subito dopo aver sollevato un oggetto da terra (tenendo il ginocchio esteso)?', self::PAIN),
            self::choice(7, 'Attualmente pratica sport o altra attività fisica?', [
                [0, 'Per niente'],
                [4, 'Allenamento modificato ± gare modificate'],
                [7, 'Allenamento completo ± gare, ma non allo stesso livello di quando sono iniziati i sintomi'],
                [10, 'Gareggio allo stesso livello o a un livello più alto di quando sono iniziati i sintomi'],
            ]),
            self::groupedChoice(8, 'Risponda SOLO alla domanda A, B oppure C.', [
                'Se non ha dolore mentre pratica sport, risponda solo alla domanda 8A.',
                'Se ha dolore mentre pratica sport, ma non le impedisce di completare l’attività, risponda solo alla domanda 8B.',
                'Se ha dolore che le impedisce di completare l’attività sportiva, risponda solo alla domanda 8C.',
            ], [
                'A' => ['Se non ha dolore mentre pratica sport, per quanto tempo riesce ad allenarsi?', $minutes(['0-20 minuti', '21-40 minuti', '41-60 minuti', '61-90 minuti', 'Più di 90 minuti'], [0, 7, 14, 21, 30])],
                'B' => ['Se ha un po’ di dolore mentre pratica sport, ma non le impedisce di completare l’allenamento, per quanto tempo riesce ad allenarsi?', $minutes(['0-15 minuti', '16-30 minuti', '31-45 minuti', '46-60 minuti', 'Più di 60 minuti'], [0, 4, 10, 14, 20])],
                'C' => ['Se ha dolore che le impedisce di completare l’allenamento nelle attività sportive, per quanto tempo riesce ad allenarsi?', $minutes(['Per niente', '1-10 minuti', '11-20 minuti', '21-30 minuti', 'Più di 30 minuti'], [0, 2, 5, 7, 10])],
            ]),
        ];
    }

    public static function scoreReading(): ?string
    {
        return 'Da 0 a 100, più alto è meglio: le persone sane ottengono in media circa 99. Minima variazione clinicamente rilevante (MCID): 22 punti (Cacchio et al. 2014).';
    }
}
