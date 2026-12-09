<?php

namespace App\Scales;

use App\Models\Scales\TenMeterWalkResult;

/**
 * 10 Meter Walk Test: the time to walk the central 10 m of a 14 m path, at the comfortable
 * speed and (optional) at the fastest one, up to three trials each. The speed is
 * 10 m / mean time; the comfortable one is interpreted (Perry et al. 1995, after stroke).
 */
class TenMeterWalk extends Scale
{
    public static function key(): string
    {
        return 'walk_10m';
    }

    public static function name(): string
    {
        return '10 Meter Walk Test (10MWT)';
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
        return 'Velocità del cammino';
    }

    public static function population(): string
    {
        return 'Adulti con disturbi del cammino (neurologici, ortopedici, anziani)';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Test di performance: misura la velocità del cammino su 10 metri, a velocità confortevole e, se serve, massima. Il percorso è di 14 m e si cronometrano i 10 m centrali, per escludere accelerazione e decelerazione.'
            ."\n\n".'Risultato: velocità in m/s. La velocità confortevole è interpretata con le soglie di Perry et al. 1995 (dopo ictus): cammino domestico, comunitario limitato, comunitario. Utile in neurologia, in geriatria e dopo interventi all\'arto inferiore.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return TenMeterWalkResult::class;
    }

    public static function instructions(): ?string
    {
        return 'Percorso rettilineo di 14 m: 2 m di accelerazione, 10 m cronometrati, 2 m di decelerazione. '
            .'Il cronometro parte quando il primo piede supera la linea dei 2 m e si ferma quando supera quella dei 12 m. '
            .'Prove a velocità confortevole ("cammini alla sua velocità abituale") e, se richiesto, a velocità massima ("cammini più veloce che può in sicurezza"). '
            .'Fino a 3 prove per velocità: si usa la media dei tempi.';
    }

    public static function questions(): array
    {
        $comfortable = 'Velocità confortevole (autoselezionata)';
        $fast = 'Velocità massima (facoltativa)';

        return [
            self::text('aid', 'Ausilio o assistenza (es. bastone, deambulatore, ortesi; nessuno)'),
            self::measure('comfortable_1', 'Prova 1', 's', 1, 300, 2, $comfortable),
            self::measure('comfortable_2', 'Prova 2', 's', 1, 300, 2),
            self::measure('comfortable_3', 'Prova 3', 's', 1, 300, 2),
            self::measure('fast_1', 'Prova 1', 's', 1, 300, 2, $fast),
            self::measure('fast_2', 'Prova 2', 's', 1, 300, 2),
            self::measure('fast_3', 'Prova 3', 's', 1, 300, 2),
        ];
    }

    public static function results(): array
    {
        $comfortable = ['comfortable_1', 'comfortable_2', 'comfortable_3'];
        $fast = ['fast_1', 'fast_2', 'fast_3'];

        return [
            'comfortable_time' => ['label' => 'Tempo medio, velocità confortevole', 'unit' => 's', 'op' => 'mean', 'items' => $comfortable, 'decimals' => 2],
            'comfortable_speed' => ['label' => 'Velocità confortevole', 'unit' => 'm/s', 'op' => 'rate', 'factor' => 10, 'items' => $comfortable, 'decimals' => 2, 'main' => true],
            'fast_time' => ['label' => 'Tempo medio, velocità massima', 'unit' => 's', 'op' => 'mean', 'items' => $fast, 'decimals' => 2],
            'fast_speed' => ['label' => 'Velocità massima', 'unit' => 'm/s', 'op' => 'rate', 'factor' => 10, 'items' => $fast, 'decimals' => 2],
        ];
    }

    public static function resultsNote(): ?string
    {
        return 'Velocità = 10 m / tempo medio delle prove. L’interpretazione si riferisce alla velocità confortevole.';
    }

    public static function interpretations(): array
    {
        return [
            ['min' => 0, 'max' => 0.39, 'label' => 'Meno di 0,4 m/s', 'text' => 'Deambulazione domestica (Perry et al. 1995, pazienti dopo ictus).'],
            ['min' => 0.4, 'max' => 0.8, 'label' => 'Da 0,4 a 0,8 m/s', 'text' => 'Deambulazione limitata nella comunità.'],
            ['min' => 0.81, 'max' => 99, 'label' => 'Più di 0,8 m/s', 'text' => 'Deambulazione nella comunità.'],
        ];
    }

    public static function scoreReading(): ?string
    {
        return 'Più alta è la velocità, meglio è. Negli anziani una variazione di 0,05 m/s è un piccolo cambiamento significativo e 0,10 m/s un cambiamento sostanziale (Perera et al. 2006); dopo un ictus la minima variazione clinicamente rilevante è di circa 0,16 m/s.';
    }
}
