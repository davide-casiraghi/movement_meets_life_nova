<?php

namespace App\Scales;

use App\Models\Scales\SixMinuteWalkResult;

/**
 * 6 Minute Walk Test (ATS 2002): the distance walked in six minutes along a corridor, with heart
 * rate, SpO2 and Borg (dyspnoea, fatigue) before and after. The result is the distance.
 */
class SixMinuteWalk extends Scale
{
    public static function key(): string
    {
        return 'walk_6min';
    }

    public static function name(): string
    {
        return '6 Minute Walk Test (6MWT)';
    }

    public static function category(): string
    {
        return 'Mobilità e performance';
    }

    public static function subcategory(): string
    {
        return 'Cammino';
    }

    public static function assesses(): string
    {
        return 'Resistenza e capacità funzionale';
    }

    public static function population(): string
    {
        return 'Adulti con patologie cardiorespiratorie, neurologiche o muscoloscheletriche; anziani';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 15 minuti, di cui 6 di cammino';
    }

    public static function description(): ?string
    {
        return 'Test di performance per la capacità di esercizio: la distanza percorsa camminando per 6 minuti lungo un corridoio, secondo le linee guida ATS 2002. Si registrano anche frequenza cardiaca, SpO2 e Borg (dispnea, fatica) prima e dopo.'
            ."\n\n".'Risultato: metri percorsi. Utile in ambito cardiorespiratorio, geriatrico e neurologico e per seguire il ricondizionamento.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return SixMinuteWalkResult::class;
    }

    public static function instructions(): ?string
    {
        return 'Corridoio rettilineo (di solito 30 m) con le inversioni segnate. Il paziente cammina avanti e indietro per 6 minuti, percorrendo più strada possibile; '
            .'può rallentare, fermarsi e riposare, e riprendere appena possibile. Ogni minuto si comunica il tempo rimanente con frasi standard, senza altri incoraggiamenti. '
            .'Prima e dopo il test si misurano frequenza cardiaca, SpO2 e Borg (dispnea e fatica).';
    }

    public static function questions(): array
    {
        return [
            self::measure('hr_before', 'Frequenza cardiaca', 'bpm', 30, 220, 0, 'Prima del test'),
            self::measure('spo2_before', 'SpO2', '%', 50, 100, 0),
            self::measure('dyspnea_before', 'Dispnea (Borg CR10)', '0-10', 0, 10, 1),
            self::measure('fatigue_before', 'Fatica (Borg CR10)', '0-10', 0, 10, 1),
            self::measure('oxygen', 'Ossigeno supplementare (0 se assente)', 'L/min', 0, 15, 1, 'Durante il test'),
            self::text('aid', 'Ausilio (es. bastone, deambulatore; nessuno)'),
            self::measure('stops', 'Pause', 'n.', 0, 50, 0),
            self::text('stop_reason', 'Motivo delle pause o dell’interruzione anticipata'),
            self::measure('distance', 'Distanza percorsa', 'm', 0, 1500, 0, 'Risultato'),
            self::measure('hr_after', 'Frequenza cardiaca', 'bpm', 30, 220, 0, 'Dopo il test'),
            self::measure('spo2_after', 'SpO2', '%', 50, 100, 0),
            self::measure('spo2_lowest', 'SpO2 minima durante il test', '%', 50, 100, 0),
            self::measure('dyspnea_after', 'Dispnea (Borg CR10)', '0-10', 0, 10, 1),
            self::measure('fatigue_after', 'Fatica (Borg CR10)', '0-10', 0, 10, 1),
        ];
    }

    public static function results(): array
    {
        return [
            'distance' => ['label' => 'Distanza percorsa', 'unit' => 'm', 'op' => 'value', 'items' => ['distance'], 'decimals' => 0, 'main' => true],
        ];
    }

    public static function resultsNote(): ?string
    {
        return 'Non esiste un valore soglia unico: confronta la distanza con i valori attesi per età, sesso, altezza e peso e con i test precedenti.';
    }

    public static function scoreReading(): ?string
    {
        return 'Più lunga è la distanza, meglio è. Negli adulti sani (40-80 anni) la distanza attesa si calcola dalle equazioni di Enright e Sherrill (1998), con altezza, peso, età e sesso. Variazione clinicamente rilevante: 25-33 m nelle malattie respiratorie croniche (Holland et al. 2014); negli anziani circa 20 m è un piccolo cambiamento significativo (Perera et al. 2006).';
    }
}
