<?php

namespace App\Scales;

use App\Models\Scales\BostonCarpalTunnelResult;

/**
 * Boston Carpal Tunnel Questionnaire (Levine et al., J Bone Joint Surg 1993), Italian version
 * (Padua R, Padua L, Romanini E, Aulisa L, Lupparelli S, Sanguinetti C, Appendice 1).
 * Symptom severity (a-m, 11 questions) and functional status (8 activities): each the mean
 * of its answers, from 1 (no symptoms / no difficulty) to 5.
 */
class BostonCarpalTunnel extends Scale
{
    private const POINTS = [1, 2, 3, 4, 5];

    private const TIMES = ['Mai', 'Una volta', 'Due o tre volte', 'Quattro o cinque volte', 'Più di cinque volte'];

    public static function key(): string
    {
        return 'bctq';
    }

    public static function name(): string
    {
        return 'Boston Carpal Tunnel Questionnaire (BCTQ)';
    }

    public static function category(): string
    {
        return 'Arto superiore';
    }

    public static function subcategory(): string
    {
        return 'Polso e mano';
    }

    public static function assesses(): string
    {
        return 'Sintomi e funzione';
    }

    public static function population(): string
    {
        return 'Sindrome del tunnel carpale (CTS)';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5-10 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario per la sindrome del tunnel carpale, in due parti: gravità dei sintomi (dolore, torpore, formicolio, debolezza, sintomi notturni) e stato funzionale (8 attività della mano).'
            ."\n\n".'Ogni parte è la media delle risposte, da 1 (nessun sintomo o difficoltà) a 5 (molto grave). Utile alla valutazione iniziale e dopo il trattamento conservativo o chirurgico.'
            ."\n\n".'Originale: Levine et al., J Bone Joint Surg 1993; versione italiana: Padua et al.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return BostonCarpalTunnelResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function questions(): array
    {
        $symptoms = [
            ['a', 'Quanto è forte il dolore alla mano o al polso che avverti durante la notte?', [
                'Non ho dolore durante la notte', 'Ho un dolore lieve durante la notte', 'Ho un dolore limitato durante la notte', 'Ho un forte dolore durante la notte', 'Ho un dolore molto forte durante la notte',
            ]],
            ['b', 'Quante volte il dolore alla mano o al polso ti ha svegliato durante la notte nel corso delle ultime due settimane?', self::TIMES],
            ['c', 'Di solito avverti dolore alla mano o al polso durante la giornata?', [
                'Non ho dolore durante la giornata', 'Ho un dolore lieve durante la giornata', 'Ho un dolore limitato durante la giornata', 'Ho un forte dolore durante la giornata', 'Ho un dolore molto forte durante la giornata',
            ]],
            ['d', 'Quante volte avverti dolore nel corso della giornata?', self::TIMES],
            ['e', 'Quanto tempo, in media, dura un episodio di dolore durante la giornata?', [
                'Non ho dolore durante la giornata', 'Meno di dieci minuti', 'Da dieci a sessanta minuti', 'Più di sessanta minuti', 'Il dolore è costante tutta la giornata',
            ]],
            ['f', 'Avverti torpore (perdita di sensibilità) alle mani?', [
                'No', 'Avverto lieve torpore', 'Avverto un torpore moderato', 'Avverto un torpore intenso', 'Avverto un torpore molto intenso',
            ]],
            ['g', 'Avverti un senso di debolezza alla mano o al polso?', [
                'Nessuna debolezza', 'Una lieve debolezza', 'Una media debolezza', 'Una forte debolezza', 'Una debolezza molto forte',
            ]],
            ['h', 'Avverti una sensazione di formicolio alle mani?', [
                'Nessun formicolio', 'Un lieve formicolio', 'Un formicolio medio', 'Un forte formicolio', 'Un formicolio molto forte',
            ]],
            ['i', 'Quanto forte è il torpore (perdita di sensibilità) o il formicolio durante la notte?', [
                'Non ho torpore o formicolio durante la notte', 'Lieve', 'Moderato', 'Forte', 'Molto forte',
            ]],
            ['l', 'Quante volte ti ha svegliato durante la notte il torpore o il formicolio nelle ultime due settimane?', self::TIMES],
            ['m', 'Avevi difficoltà nello stringere e usare un oggetto piccolo come una penna o una matita?', [
                'Nessuna difficoltà', 'Una lieve difficoltà', 'Una difficoltà media', 'Una forte difficoltà', 'Una difficoltà molto forte',
            ]],
        ];
        $activities = ['Scrivere', 'Abbottonare i vestiti', 'Sfogliare un libro', 'Prendere il telefono', 'Svitare un coperchio di un barattolo', 'Svolgere le faccende a casa', 'Portare pacchi pesanti', 'Fare il bagno e vestirsi'];

        $questions = [];
        foreach ($symptoms as $index => [$code, $text, $labels]) {
            $questions[] = ['code' => $code] + self::coded($index + 1, $text, $labels, self::POINTS,
                $index === 0 ? '1ª Parte (sintomatologia soggettiva dolorosa e parestesica)' : null);
        }
        foreach ($activities as $index => $text) {
            $questions[] = ['code' => (string) ($index + 1)] + self::coded($index + 12, $text, ['Nessuna', 'Lieve', 'Media', 'Severa', 'Impossibilità'], self::POINTS,
                $index === 0 ? '2ª Parte (funzionalità della mano affetta). Nel corso delle ultime due settimane hai avvertito dei sintomi alla mano o al polso che ti hanno creato difficoltà nello svolgimento delle attività elencate qui di seguito? '
                    .'Segna per favore il numero che meglio si correla alla capacità di svolgere le seguenti attività. Difficoltà nell’attività:' : null);
        }

        return $questions;
    }

    public static function domains(): array
    {
        return [
            'symptoms' => ['label' => 'Gravità dei sintomi (a-m)', 'items' => array_map(fn (int $n) => 'q'.$n, range(1, 11)), 'max' => 5],
            'function' => ['label' => 'Stato funzionale (attività 1-8)', 'items' => array_map(fn (int $n) => 'q'.$n, range(12, 19)), 'max' => 5],
        ];
    }

    public static function domainsNote(): ?string
    {
        return 'Ogni parte è la media delle risposte date, da 1 (nessun sintomo, nessuna difficoltà) a 5 (sintomi più gravi, attività impossibile).';
    }

    public static function scoreReading(): ?string
    {
        return 'Ogni parte da 1 a 5, più basso è meglio. La minima variazione clinicamente rilevante cambia molto tra gli studi (per esempio circa 1,5 punti dopo l’intervento di decompressione, meno nel trattamento conservativo): confronta il punteggio nel tempo.';
    }
}
