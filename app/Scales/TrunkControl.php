<?php

namespace App\Scales;

use App\Models\Scales\TrunkControlResult;

/**
 * Trunk Control Test (TCT; Collin C, Wade D, J Neurol Neurosurg Psychiatry 1990), Italian form.
 * Observed and scored by the physiotherapist: four activities on the couch, each 0, 12 or 25
 * points; total 0-100.
 */
class TrunkControl extends Scale
{
    private const LEVELS = [
        [25, 'Capace di completare normalmente l’azione'],
        [12, 'Capace di eseguire l’azione usando strategie particolari oppure un compenso non neuromuscolare'],
        [0, 'Incapace di compiere l’azione senza aiuto'],
    ];

    public static function key(): string
    {
        return 'tct';
    }

    public static function name(): string
    {
        return 'Trunk Control Test (TCT)';
    }

    public static function category(): string
    {
        return 'Neurologia';
    }

    public static function subcategory(): string
    {
        return 'Ictus';
    }

    public static function assesses(): string
    {
        return 'Controllo del tronco';
    }

    public static function population(): string
    {
        return 'Ictus e altre patologie neurologiche, soprattutto in fase acuta e subacuta';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Test osservazionale rapido del controllo del tronco: il paziente, sul lettino, rotola verso il lato malato e verso il lato sano, mantiene l’equilibrio seduto sul bordo del lettino senza appoggiare i piedi per almeno 30 secondi e si mette seduto dalla posizione distesa.'
            ."\n\n".'Ogni attività vale 0 (incapace senza aiuto), 12 (con strategie particolari o compensi) o 25 (normale): totale da 0 a 100, più alto è meglio. Dopo un ictus è un buon indicatore precoce del recupero motorio e del cammino.'
            ."\n\n".'Originale: Collin e Wade, J Neurol Neurosurg Psychiatry 1990.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return TrunkControlResult::class;
    }

    public static function therapistOnly(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Paziente disteso sul lettino.';
    }

    public static function questions(): array
    {
        return [
            self::choice(1, 'Rotolare verso il lato malato', self::LEVELS),
            self::choice(2, 'Rotolare verso il lato sano', self::LEVELS),
            self::choice(3, 'Mantenere l’equilibrio in posizione seduta sul bordo del lettino senza appoggiare i piedi sul pavimento, per almeno 30"', self::LEVELS),
            self::choice(4, 'Mettersi seduto dalla posizione distesa', self::LEVELS),
        ];
    }

    public static function totalNote(): ?string
    {
        return 'Da 0 a 100, più alto è meglio: ogni attività vale 25 (normale), 12 (con strategie particolari o compensi non neuromuscolari) o 0 (incapace senza aiuto).';
    }

    public static function scoreReading(): ?string
    {
        return 'Da 0 a 100, più alto è meglio. Nello studio originale i pazienti che camminavano senza aiuto avevano una mediana di 61 punti (Collin e Wade 1990); più è buono il controllo del tronco all’inizio, migliore è il recupero del cammino (Franchignoni et al. 1997). Nei pazienti cronici molti raggiungono il massimo (effetto tetto). Una minima variazione clinicamente rilevante (MCID) non è stabilita.';
    }
}
