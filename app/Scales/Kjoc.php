<?php

namespace App\Scales;

use App\Models\Scales\KjocResult;

/**
 * Kerlan-Jobe Orthopaedic Clinic Shoulder and Elbow Score (KJOC), Italian version (supplementary
 * material ESM1, 10195_2017_467). The history of the arm (not scored), then 10 questions on a line
 * from 0 (worst) to 10 (no problems): total 0-100, higher is better.
 */
class Kjoc extends Scale
{
    private const YES_NO = ['si' => 'Sì', 'no' => 'No'];

    public static function key(): string
    {
        return 'kjoc';
    }

    public static function name(): string
    {
        return 'Punteggio di Spalla e Gomito della Clinica Ortopedica Kerlan-Jobe (KJOC)';
    }

    public static function category(): string
    {
        return 'Arto superiore';
    }

    public static function subcategory(): string
    {
        return 'Spalla';
    }

    public static function assesses(): string
    {
        return 'Sintomi, funzione, partecipazione';
    }

    public static function population(): string
    {
        return 'Atleti overhead';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario per gli atleti overhead (lancio, pallavolo, tennis, nuoto...) con disturbi di spalla o gomito. Dopo un\'anamnesi sulla lesione e sul livello agonistico, 10 domande valutano sintomi, rendimento e partecipazione allo sport.'
            ."\n\n".'Punteggio da 0 a 100: 100 = nessun problema al braccio. Pensato per cogliere anche i problemi lievi degli sportivi, che i questionari generici non vedono.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return KjocResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function questions(): array
    {
        $optional = fn (array $question, ?string $section = null) => ['optional' => true, 'section' => $section] + $question;
        // A line of 10 cm (VAS), as in the original: a click puts the X, the value is the distance in mm
        // from the left end (0-100) and the score of the question is mm / 10 (85 mm = 8,5).
        $line = function (int $number, string $text, string $worst, string $best, ?string $section = null) {
            $question = ['section' => $section, 'vas' => ['worst' => $worst, 'best' => $best, 'max' => 100, 'scale' => 10]] + self::zeroToTen($number, $text);
            $question['options'] = [];
            foreach (range(0, 100) as $mm) {
                $question['options'][(string) $mm] = ['label' => (string) $mm, 'score' => $mm / 10];
            }

            return $question;
        };

        return [
            $optional(self::detail('dominant', 'Arto dominante', ['d' => 'Destro', 's' => 'Sinistro', 'ambidestro' => 'Ambidestro'])),
            self::text('sport', 'Sport'),
            self::text('role', 'Ruolo'),
            self::text('years', 'Anni di attività'),
            $optional(self::detail('injured', 'Il tuo braccio è attualmente infortunato?', self::YES_NO),
                'Ti chiediamo cortesemente di rispondere alle seguenti domande relative solo alla tua anamnesi di lesioni al braccio:'),
            $optional(self::detail('playing', 'Stai giocando o praticando attivamente il tuo sport?', self::YES_NO)),
            $optional(self::detail('missed', 'Nel corso dell’ultimo anno hai mai saltato gare o allenamenti per una lesione alla spalla o al braccio?', self::YES_NO)),
            $optional(self::detail('diagnosed', 'Ti è stato diagnosticato uno strappo o distorsione alla spalla o al braccio?', self::YES_NO)),
            self::text('diagnosis', 'In caso di risposta affermativa qual è stata la diagnosi?'),
            $optional(self::detail('treated', 'Sei stato curato per una lesione della spalla o del braccio?', self::YES_NO)),
            self::text('treatment', 'Se sì, qual è stato il trattamento? (è consentito dare più di una risposta: riposo, terapia, intervento chirurgico)'),
            $optional(self::detail('level', 'Livello agonistico nel tuo attuale sport', [
                'pro_major' => 'Professionistico serie maggiori',
                'pro_minor' => 'Professionistico serie minori',
                'school_national' => 'Livello scolastico nazionale',
                'school_local' => 'Scolastico locale',
            ]), 'Ti chiediamo cortesemente di descrivere il tuo livello agonistico nel tuo attuale sport:'),
            self::text('highest_level', 'Qual è il livello agonistico più alto che hai raggiunto?'),
            self::text('current_level', 'Qual è il tuo attuale livello agonistico?'),
            $optional(self::detail('level_injury', 'Se il tuo livello agonistico attuale non è quello più alto che hai raggiunto, credi che sia dovuto ad una lesione del tuo braccio?', self::YES_NO)),
            $optional(self::detail('status', 'Ti chiediamo cortesemente di barrare la risposta che descrive al meglio il tuo attuale stato:', [
                'no_problem' => 'Gioco senza alcun problema al braccio',
                'problem' => 'Gioco ma con problema al braccio',
                'not_playing' => 'Non gioco a causa di problemi al braccio',
            ])),
            $line(1, 'Quanto è difficile rilassarti o riscaldarti prima della competizione o dell’allenamento?',
                'Non mi sento mai rilassato in gara o in allenamento', 'Normale tempo di riscaldamento',
                'Istruzioni per gli atleti: le seguenti domande riguardano la tua condizione fisica durante la gara e in allenamento. A meno che non sia diversamente specificato, tutte le domande riguardano la tua spalla e gomito. '
                .'Ti chiediamo cortesemente di selezionare un numero che corrisponde al tuo attuale livello.'),
            $line(2, 'Quanto dolore hai sentito nella tua spalla o gomito?', 'Dolore a riposo', 'Nessun dolore durante la competizione'),
            $line(3, 'Quanta debolezza o fatica (i.e., perdita di forza) hai provato nella tua spalla o gomito?',
                'Debolezza o fatica che mi ha precluso ogni competizione', 'Nessuna debolezza, normale fatica in competizione'),
            $line(4, 'Quanto instabile senti la tua spalla durante la competizione?', '“Salta fuori” abitualmente', 'No instabilità'),
            $line(5, 'I fastidi al tuo braccio quanto hanno influenzato i rapporti con il tuo allenatore, la tua amministrazione e i tuoi agenti?',
                'Ho lasciato la squadra, sono stato ceduto, oggetto di rinuncia, ho perso il contratto o la borsa di studio', 'Niente affatto'),
            $line(6, 'In che misura hai dovuto modificare il tuo movimento nel lancio, servizio, battuta, ecc. a causa del tuo braccio?',
                'Cambiamento completo, non eseguo più quel movimento', 'Nessun cambiamento nel movimento',
                'Le seguenti domande si riferiscono al tuo livello agonistico nel tuo attuale sport. Ti chiediamo cortesemente di selezionare un numero che corrisponde al tuo attuale livello.'),
            $line(7, 'Che limiti ha la tua velocità o potenza a causa del tuo braccio?',
                'Ho perso tutta la forza, mi sono dedicato a gare di abilità o sulla distanza', 'Nessun cambiamento in velocità/potenza'),
            $line(8, 'Che limiti di resistenza in partita hai a causa del tuo braccio?',
                'Notevole limitazione (per es. sono diventato una riserva, sono passato a gare brevi)', 'Nessuna limitazione nella resistenza in competizione'),
            $line(9, 'In che misura il tuo controllo (lanci, servizi, battute, ecc.) ha sofferto a causa del tuo braccio?',
                'Controllo imprevedibile di tutti i lanci, servizi, battute, ecc.', 'Nessuna perdita di controllo'),
            $line(10, 'In che misura il tuo braccio influenza il tuo livello agonistico nel tuo sport (cioè il tuo braccio ti impedisce di essere al massimo del tuo potenziale)?',
                'Non posso fare attività agonistica, ho dovuto cambiare sport', 'Gioco al livello agonistico desiderato'),
        ];
    }

    public static function totalNote(): ?string
    {
        return 'Somma delle 10 domande (ognuna da 0 a 10, con un decimale: la distanza in mm della X dall’inizio della linea di 10 cm, diviso 10): da 0 a 100, più alto è meglio (100 = nessun problema al braccio). Le domande sull’anamnesi non entrano nel punteggio.';
    }

    public static function scoreReading(): ?string
    {
        return 'Da 0 a 100, più alto è meglio: gli atleti overhead senza disturbi ottengono di solito più di 90. Nei lanciatori giovani un punteggio sotto 90 a inizio stagione è stato associato a un rischio di infortunio circa 3,5 volte maggiore. Una minima variazione clinicamente rilevante (MCID) non è stabilita.';
    }
}
