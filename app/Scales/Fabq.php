<?php

namespace App\Scales;

use App\Models\Scales\FabqResult;

/**
 * Fear-Avoidance Beliefs Questionnaire (FABQ), Italian translation by Claude (not official) of the
 * original English (Waddell G et al., Pain 1993;52:157-168). 16 statements from 0 (completamente
 * in disaccordo) to 6 (completamente d'accordo); two subscales: work (6, 7, 9, 10, 11, 12, 15:
 * 0-42) and physical activity (2-5: 0-24). Items 1, 8, 13, 14 and 16 are not scored.
 */
class Fabq extends Scale
{
    private const HINT = "0 = completamente in disaccordo\n3 = incerto\n6 = completamente d’accordo";

    public static function key(): string
    {
        return 'fabq';
    }

    public static function name(): string
    {
        return 'Fear-Avoidance Beliefs Questionnaire (FABQ)';
    }

    public static function category(): string
    {
        return 'Dolore';
    }

    public static function subcategory(): string
    {
        return 'Fattori psicosociali';
    }

    public static function assesses(): string
    {
        return 'Credenze di paura ed evitamento verso l’attività fisica e il lavoro';
    }

    public static function population(): string
    {
        return 'Lombalgia (acuta e cronica)';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Valuta quanto il paziente crede che l’attività fisica e il lavoro causino o peggiorino il suo mal di schiena: credenze che portano a evitare il movimento e che si associano a una maggiore disabilità e a un rientro al lavoro più difficile.'
            ."\n\n".'Due sottoscale: lavoro (domande 6, 7, 9, 10, 11, 12, 15; da 0 a 42) e attività fisica (domande 2-5; da 0 a 24). Più il punteggio è alto, più forti sono le credenze di paura ed evitamento. Le domande 1, 8, 13, 14 e 16 non entrano nel punteggio.'
            ."\n\n".'Originale: Waddell et al., Pain 1993. La traduzione italiana qui usata non è quella ufficiale (FABQ-I, Monticone et al., Spine 2012, a 12 domande): vedi la nota per il terapista.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-03';
    }

    public static function model(): string
    {
        return FabqResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Ecco alcune delle cose che altri pazienti ci hanno detto sul loro dolore. Per ciascuna affermazione selezioni un numero da 0 a 6 per indicare quanto le attività fisiche, come piegarsi, sollevare pesi, camminare o guidare, influiscono o influirebbero sul SUO mal di schiena.';
    }

    public static function questions(): array
    {
        $statements = [
            1 => 'Il mio dolore è stato causato dall’attività fisica',
            'L’attività fisica peggiora il mio dolore',
            'L’attività fisica potrebbe danneggiare la mia schiena',
            'Non dovrei fare attività fisiche che (potrebbero) peggiorare il mio dolore',
            'Non posso fare attività fisiche che (potrebbero) peggiorare il mio dolore',
            'Il mio dolore è stato causato dal mio lavoro o da un infortunio sul lavoro',
            'Il mio lavoro ha aggravato il mio dolore',
            'Ho una richiesta di risarcimento per il mio dolore',
            'Il mio lavoro è troppo pesante per me',
            'Il mio lavoro peggiora, o peggiorerebbe, il mio dolore',
            'Il mio lavoro potrebbe danneggiare la mia schiena',
            'Non dovrei svolgere il mio lavoro abituale con il dolore che ho ora',
            'Non posso svolgere il mio lavoro abituale con il dolore che ho ora',
            'Non posso svolgere il mio lavoro abituale finché il mio dolore non sarà curato',
            'Non penso che tornerò al mio lavoro abituale entro 3 mesi',
            'Non penso che riuscirò mai a tornare a quel lavoro',
        ];

        $questions = [];
        foreach ($statements as $number => $text) {
            // 0-6: the scale 0-10 without 7-10.
            $question = self::zeroToTen($number, $text, self::HINT);
            $question['options'] = array_slice($question['options'], 0, 7, true);
            if ($number === 6) {
                $question = ['section' => 'Le seguenti affermazioni riguardano quanto il suo lavoro abituale influisce o influirebbe sul suo mal di schiena.'] + $question;
            }
            $questions[] = $question;
        }

        return $questions;
    }

    public static function domains(): array
    {
        return [
            'work' => ['label' => 'Lavoro (FABQ-W: 6, 7, 9, 10, 11, 12, 15)', 'items' => ['q6', 'q7', 'q9', 'q10', 'q11', 'q12', 'q15'], 'sum' => true],
            'physical' => ['label' => 'Attività fisica (FABQ-PA: 2-5)', 'items' => ['q2', 'q3', 'q4', 'q5'], 'sum' => true],
        ];
    }

    public static function domainsNote(): ?string
    {
        return 'Somma delle risposte (0-6) delle domande di ogni sottoscala: più alto, più forti le credenze di paura ed evitamento. Le domande 1, 8, 13, 14 e 16 non entrano nel punteggio (Waddell et al. 1993).';
    }

    public static function therapistNote(): ?string
    {
        return 'Traduzione italiana NON ufficiale e non validata, fatta da Claude (l’assistente AI del gestionale) dal questionario inglese originale a 16 domande (Waddell et al., Pain 1993). '
            .'La versione italiana ufficiale (FABQ-I, Monticone et al., Spine 2012) ha 12 domande in 2 fattori, ma il suo testo non era disponibile: '
            .'i punteggi sono confrontabili con la letteratura sul FABQ originale, non con quella sulla FABQ-I.'
            ."\n\n".'Adattamenti: "cerchi un numero" è diventato "selezioni un numero"; il "SUO mal di schiena" è in maiuscolo perché nell’originale "your" è in corsivo.'
            ."\n\n".'Le domande sul lavoro (6-16) sono obbligatorie come nell’originale: anche un paziente che non lavora (per esempio in pensione) deve rispondere.'
            ."\n\n".'Non ci sono soglie di interpretazione: quelle citate in letteratura vengono da studi diversi e non fanno parte del questionario.';
    }
}
