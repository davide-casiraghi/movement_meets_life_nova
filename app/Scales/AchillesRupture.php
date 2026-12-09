<?php

namespace App\Scales;

use App\Models\Scales\AchillesRuptureResult;

/**
 * Achilles tendon Total Rupture Score (ATRS), Italian version: ten questions from 0 (grave
 * limitazione) to 10 (nessuna limitazione); the total, 0-100, is the sum (100: no limitation).
 */
class AchillesRupture extends Scale
{
    private const HINT = '0 = grave limitazione, 10 = nessuna limitazione';

    public static function key(): string
    {
        return 'atrs';
    }

    public static function name(): string
    {
        return 'Achilles tendon Total Rupture Score (ATRS)';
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
        return 'Outcome dopo rottura totale del tendine d’Achille';
    }

    public static function population(): string
    {
        return 'Rottura totale del tendine d’Achille, trattata chirurgicamente o in modo conservativo';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Valuta sintomi e funzione dopo una rottura totale del tendine d\'Achille, trattata con chirurgia o in modo conservativo: forza, stanchezza, rigidità, dolore, attività quotidiane, terreno irregolare, scale, corsa, salto, lavoro fisico.'
            ."\n\n".'Punteggio da 0 a 100: 100 = nessuna limitazione. Utile per seguire il recupero nei mesi dopo la rottura.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return AchillesRuptureResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Questo questionario intende valutare le limitazioni/difficoltà che Lei prova a causa della lesione del Suo tendine di Achille. '
            .'Risponda a ciascuna domanda, quantificando le Sue limitazioni/difficoltà da 0 a 10 (solo una risposta per ciascuna domanda). '
            .'Ricordi: 0=grave limitazione, 10=nessuna limitazione. Marchi il numero che meglio rispecchia il Suo livello di impedimento.';
    }

    public static function questions(): array
    {
        return [
            self::zeroToTen(1, 'Ha delle limitazioni dovute alla diminuzione della forza del polpaccio/tendine di achille/piede?', self::HINT),
            self::zeroToTen(2, 'Ha delle limitazioni dovute alla stanchezza al polpaccio/tendine di achille/piede?', self::HINT),
            self::zeroToTen(3, 'Ha delle limitazioni dovute alla rigidità del polpaccio/tendine di achille/piede?', self::HINT),
            self::zeroToTen(4, 'Ha delle limitazioni dovute al dolore al polpaccio/tendine di achille/piede?', self::HINT),
            self::zeroToTen(5, 'Ha difficoltà nello svolgimento delle Sue attività quotidiane abituali?', self::HINT),
            self::zeroToTen(6, 'Ha difficoltà quando cammina su una superficie irregolare?', self::HINT),
            self::zeroToTen(7, 'Ha difficoltà quando sale rapidamente le scale o cammina in salita?', self::HINT),
            self::zeroToTen(8, 'Ha difficoltà durante le attività che includono la corsa?', self::HINT),
            self::zeroToTen(9, 'Ha difficoltà durante le attività che includono i salti?', self::HINT),
            self::zeroToTen(10, 'E’ limitato quando esegue lavori pesanti?', self::HINT),
        ];
    }

    public static function scoreReading(): ?string
    {
        return 'Da 0 a 100, più alto è meglio (100 = nessun sintomo né limitazione). Minima variazione rilevabile: circa 7 punti (Carmont et al. 2013); una minima variazione clinicamente rilevante (MCID) non è ancora stabilita.';
    }
}
