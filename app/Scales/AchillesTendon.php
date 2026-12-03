<?php

namespace App\Scales;

use App\Models\Scales\AchillesTendonResult;

/** Valutazione Tendinopatia Achillea (VISA-A-I): questions 1-6 from 0 to 10, question 7 worth 0, 4, 7 or 10 points. */
class AchillesTendon extends Scale
{
    private const PAIN = "0 = Dolore forte\n10 = Nessun dolore";

    public static function key(): string
    {
        return 'achilles';
    }

    public static function name(): string
    {
        return 'Valutazione Tendinopatia Achillea (VISA-A-I)';
    }

    public static function updatedOn(): string
    {
        return '2026-12-03';
    }

    public static function model(): string
    {
        return AchillesTendonResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function questions(): array
    {
        return [
            self::zeroToTen(1, 'Per quanti minuti ha dolore nella regione del tendine di Achille al risveglio?', "10 = 100 minuti\n0 = 0 minuti"),
            self::zeroToTen(2, "Una volta riscaldato, ha dolore allungando al massimo il tendine con l'avampiede sul bordo di un gradino? (Tenendo il ginocchio esteso e rigido)", self::PAIN),
            self::zeroToTen(3, 'Dopo aver camminato per 30 minuti in pianura, ha dolore nelle due ore successive? (Se non le è possibile camminare per 30 minuti in pianura a causa del dolore al tendine di Achille, in questa domanda il punteggio sarà 0)', self::PAIN),
            self::zeroToTen(4, "Ha dolore a scendere le scale ad un'andatura normale?"),
            self::zeroToTen(5, 'Ha dolore durante o immediatamente dopo essere andato sulla punta dei piedi per 10 volte da una superficie piana sulla gamba il cui tendine di Achille fa male?', self::PAIN),
            self::zeroToTen(6, 'Quanti saltelli a una gamba può fare senza aver dolore?', self::PAIN),
            self::choice(7, 'Svolge regolarmente sport o attività fisica?', [
                0 => 'No, per niente',
                4 => "L'allenamento e la partecipazione alle gare sono stati modificati",
                7 => "Allenamento completo, ma le gare non sono più allo stesso livello di prima dell'esordio dei sintomi",
                10 => 'Gare allo stesso livello o a livello più alto rispetto a quando sono iniziati i sintomi',
            ]),
        ];
    }
}
