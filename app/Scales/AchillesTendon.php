<?php

namespace App\Scales;

use App\Models\Scales\AchillesTendonResult;

/**
 * Valutazione Tendinopatia Achillea (VISA-A), the Italian VISA-A (Maffulli et al.,
 * Disability and Rehabilitation 2008): questions 1-6 from 0 to 10, 7 and 9 up to 5 points,
 * 8 and 10 up to 15 in one of A, B or C. Total out of 100.
 */
class AchillesTendon extends Scale
{
    private const PAIN = "0 = Dolore forte\n10 = Nessun dolore";

    private const MINUTES = ['0 minuti', '1–10 minuti', '11–20 minuti', '21–30 minuti', '> 30 minuti'];

    public static function key(): string
    {
        return 'achilles';
    }

    public static function name(): string
    {
        return 'Valutazione Tendinopatia Achillea (VISA-A)';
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
        return 'Severità, monitoraggio del trattamento';
    }

    public static function population(): string
    {
        return 'Tendinopatia achillea cronica (NO rotture complete, donne incinte)';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario specifico per la tendinopatia achillea (corpo del tendine). Valuta la gravità dei sintomi e quanto limitano le attività: rigidità e dolore, carico in piedi, saltelli, partecipazione allo sport.'
            ."\n\n".'Punteggio da 0 a 100: 100 = nessun sintomo e nessuna limitazione. Utile alla valutazione iniziale e per seguire l\'evoluzione durante il programma di carico.'
            ."\n\n".'Versione italiana: Maffulli et al., Disabil Rehabil 2008.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return AchillesTendonResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    /** The heading of the official Italian version (Maffulli et al. 2008). */
    public static function instructions(): ?string
    {
        return "Specifico per dolore nella regione del tendine d'Achille";
    }

    public static function questions(): array
    {
        return [
            self::detail('side', 'Lato affetto', ['destro' => 'Destro', 'sinistro' => 'Sinistro']),
            self::zeroToTen(1, 'Per quanti minuti ha dolore nella regione del tendine di Achille al risveglio?', "0 = 100 minuti\n10 = 0 minuti"),
            self::zeroToTen(2, "Una volta riscaldato, ha dolore allungando al massimo il tendine con l'avampiede sul bordo di un gradino? (Tenendo il ginocchio esteso e rigido)", self::PAIN),
            self::zeroToTen(3, 'Dopo aver camminato per 30 minuti in pianura, ha dolore nelle due ore successive? (Se non le è possibile camminare per 30 minuti in pianura a causa del dolore al tendine di Achille, in questa domanda il punteggio sarà 0)', self::PAIN),
            self::zeroToTen(4, "Ha dolore a scendere le scale ad un'andatura normale?", self::PAIN),
            self::zeroToTen(5, 'Ha dolore durante o immediatamente dopo essere andato sulla punta dei piedi per 10 volte da una superficie piana sulla gamba il cui tendine di Achille fa male?', self::PAIN),
            self::zeroToTen(6, 'Quanti saltelli a una gamba può fare senza aver dolore?', self::PAIN),
            self::choice(7, 'Svolge regolarmente sport o attività fisica?', [
                [0, 'No, per niente'],
                [2, "L'allenamento e la partecipazione alle gare sono stati modificati"],
                [3.5, "Allenamento completo, ma le gare non sono più allo stesso livello di prima dell'esordio dei sintomi"],
                [5, 'Gare allo stesso livello o livello più alto rispetto a quando sono iniziati i sintomi'],
            ]),
            self::groupedChoice(8, 'Risponda alla domanda A, B o C.', [
                'Se non ha dolore praticando sport, completi solo la domanda 8A.',
                "Se ha dolore praticando sport, ma il dolore non è tale da impedirle di portare a termine l'attività sportiva, completi solo la domanda 8B.",
                "Se ha dolore praticando sport tale da impedirle di portare a termine l'attività sportiva, completi solo la domanda 8C.",
            ], [
                'A' => ['Se non ha dolore praticando sport, per quanto tempo lo può praticare?', self::minutes([0, 3.5, 7, 10.5, 15])],
                'B' => ["Se ha dolore praticando sport, ma il dolore non è tale da impedirle di portare a termine l'attività sportiva, per quanto tempo lo può praticare?", self::minutes([0, 2, 5, 7, 10])],
                'C' => ["Se ha dolore praticando sport tale da impedirle di portare a termine l'attività, per quanto tempo lo può praticare?", self::minutes([0, 1, 2.5, 3.5, 5])],
            ]),
            self::choice(9, 'È in grado di lavorare allo stato attuale?', [
                [0, 'No, per niente'],
                [2, 'Ho modificato la mia attività lavorativa (meno attività fisica)'],
                [3.5, "Ho ripreso la mia attività lavorativa, ma non allo stesso livello di prima della insorgenza dei sintomi"],
                [5, 'Non ho modificato la mia attività lavorativa da quando sono incominciati i sintomi'],
            ]),
            self::groupedChoice(10, 'Risponda solamente alla domanda A, B o C.', [
                "Se non ha dolore durante la sua attività lavorativa, risponda solo alla domanda 10A.",
                "Se ha dolore durante la sua attività lavorativa, ma il dolore non è tale da impedirle di portarla avanti, risponda solo alla domanda 10B.",
                "Se ha dolore durante la sua attività lavorativa tale da impedirle di portarla avanti, risponda solo alla domanda 10C.",
            ], [
                'A' => ["Se non ha dolore durante la sua attività lavorativa, per quanto tempo può lavorare?", self::minutes([0, 3.5, 7, 10.5, 15])],
                'B' => ["Se ha dolore durante la sua attività lavorativa, ma il dolore non è tale da impedirle di portarla avanti, per quanto tempo può lavorare?", self::minutes([0, 2, 5, 7, 10])],
                'C' => ["Se ha dolore durante la sua attività lavorativa tale da impedirle di portarla avanti, per quanto tempo può lavorare?", self::minutes([0, 1, 2.5, 3.5, 5])],
            ]),
            self::text('comments', "La preghiamo di voler scrivere, a parole sue, suggerimenti alle domande di cui sopra che possano aiutarci a misurare la severità del suo dolore nella regione del tendine di Achille. Come può determinare se il suo tendine di Achille ha problemi o meno?"),
        ];
    }

    /** The five durations of 8 and 10 with their points. */
    private static function minutes(array $scores): array
    {
        return array_map(null, $scores, self::MINUTES);
    }

    public static function scoreReading(): ?string
    {
        return 'Da 0 a 100, più alto è meglio: le persone senza disturbi al tendine d’Achille ottengono in media 96-98. Minima variazione clinicamente rilevante (MCID): circa 6,5 punti (McCormack et al. 2015); minima variazione rilevabile: circa 7 punti.';
    }
}
