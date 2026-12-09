<?php

namespace App\Scales;

use App\Models\Scales\Sf36Result;

/**
 * SF-36, the official Italian version of Apolone et al. 1997 (IQOLA project), from the English
 * original of Ware and Sherbourne 1992. No total: eight domains from 0 to 100 (the higher, the
 * better), scored as the RAND 36-Item Health Survey 1.0 (Hays et al. 1993): every answer becomes
 * 0-100 and a domain is the mean of its questions answered. Question 2 is reported alone.
 */
class Sf36 extends Scale
{
    /** Points of the answers 1, 2, 3... (the order of the paper form). */
    private const FIVE_DOWN = [100, 75, 50, 25, 0];

    private const FIVE_UP = [0, 25, 50, 75, 100];

    private const SIX_DOWN = [100, 80, 60, 40, 20, 0];

    private const SIX_UP = [0, 20, 40, 60, 80, 100];

    private const LIMITS = ['Sì, mi limita parecchio', 'Sì, mi limita parzialmente', 'No, non mi limita per nulla'];

    private const YES_NO = ['Sì', 'No'];

    private const TIME = ['Sempre', 'Quasi sempre', 'Molto tempo', 'Una parte del tempo', 'Quasi mai', 'Mai'];

    private const TRUE_FALSE = ['Certamente vero', 'In gran parte vero', 'Non so', 'In gran parte falso', 'Certamente falso'];

    public static function key(): string
    {
        return 'sf36';
    }

    public static function name(): string
    {
        return 'Questionario sullo stato di salute (SF-36)';
    }

    public static function category(): string
    {
        return 'Scale generiche e esito globale';
    }

    public static function subcategory(): string
    {
        return 'Qualità di vita';
    }

    public static function assesses(): string
    {
        return 'Stato di salute e qualità della vita (8 domini)';
    }

    public static function population(): string
    {
        return 'Adulti, qualsiasi condizione di salute';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 10 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario generico sullo stato di salute e sulla qualità di vita, non legato a una patologia. 36 domande descrivono 8 dimensioni: attività fisica, limitazioni dovute alla salute fisica, dolore fisico, salute in generale, vitalità, attività sociali, limitazioni dovute allo stato emotivo, salute mentale.'
            ."\n\n".'Ogni dimensione va da 0 a 100 (più alto è meglio); non c\'è un punteggio totale. Utile per vedere l\'impatto globale della condizione, anche accanto a una scala specifica.'
            ."\n\n".'Versione italiana: Apolone et al. 1997 (progetto IQOLA).';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return Sf36Result::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Scelga una risposta per ogni domanda';
    }

    public static function questions(): array
    {
        $activities = 'Le seguenti domande riguardano alcune attività che potrebbe svolgere nel corso di una qualsiasi giornata. Ci dica, scegliendo una risposta per ogni riga, se attualmente la Sua salute La limita nello svolgimento di queste attività.';
        $physical = 'Nelle ultime quattro settimane, ha riscontrato i seguenti problemi sul lavoro o nelle altre attività quotidiane, a causa della Sua salute fisica? Risponda Sì o No a ciascuna domanda.';
        $emotional = 'Nelle ultime quattro settimane, ha riscontrato i seguenti problemi sul lavoro o nelle altre attività quotidiane, a causa del Suo stato emotivo (quale il sentirsi depresso o ansioso)? Risponda Sì o No a ciascuna domanda.';
        $feelings = 'Le seguenti domande si riferiscono a come si è sentito nelle ultime quattro settimane. Risponda a ciascuna domanda scegliendo la risposta che più si avvicina al Suo caso. Per quanto tempo nelle ultime quattro settimane si è sentito…';
        $statements = 'Scelga, per ogni domanda, la risposta che meglio descrive quanto siano Vere o False le seguenti affermazioni.';

        return [
            self::coded(1, 'In generale direbbe che la Sua salute è…', ['Eccellente', 'Molto buona', 'Buona', 'Passabile', 'Scadente'], self::FIVE_DOWN),
            self::coded(2, 'Rispetto a un anno fa, come giudicherebbe, ora, la Sua salute in generale?', [
                'Decisamente migliore adesso rispetto a un anno fa',
                'Un po’ migliore adesso rispetto a un anno fa',
                'Più o meno uguale rispetto a un anno fa',
                'Un po’ peggiore adesso rispetto a un anno fa',
                'Decisamente peggiore adesso rispetto a un anno fa',
            ], self::FIVE_DOWN),
            self::coded(3, 'Attività fisicamente impegnative, come correre, sollevare oggetti pesanti, praticare sport faticosi', self::LIMITS, [0, 50, 100], $activities),
            self::coded(4, 'Attività di moderato impegno fisico, come spostare un tavolo, usare l’aspirapolvere, giocare a bocce o fare un giretto in bicicletta', self::LIMITS, [0, 50, 100]),
            self::coded(5, 'Sollevare o portare le borse della spesa', self::LIMITS, [0, 50, 100]),
            self::coded(6, 'Salire qualche piano di scale', self::LIMITS, [0, 50, 100]),
            self::coded(7, 'Salire un piano di scale', self::LIMITS, [0, 50, 100]),
            self::coded(8, 'Piegarsi, inginocchiarsi o chinarsi', self::LIMITS, [0, 50, 100]),
            self::coded(9, 'Camminare per un chilometro', self::LIMITS, [0, 50, 100]),
            self::coded(10, 'Camminare per qualche centinaia di metri', self::LIMITS, [0, 50, 100]),
            self::coded(11, 'Camminare per circa cento metri', self::LIMITS, [0, 50, 100]),
            self::coded(12, 'Fare il bagno o vestirsi da soli', self::LIMITS, [0, 50, 100]),
            self::coded(13, 'Ha ridotto il tempo dedicato al lavoro o ad altre attività', self::YES_NO, [0, 100], $physical),
            self::coded(14, 'Ha reso meno di quanto avrebbe voluto', self::YES_NO, [0, 100]),
            self::coded(15, 'Ha dovuto limitare alcuni tipi di lavoro o di altre attività', self::YES_NO, [0, 100]),
            self::coded(16, 'Ha avuto difficoltà nell’eseguire il lavoro o altre attività (ad esempio, ha fatto più fatica)', self::YES_NO, [0, 100]),
            self::coded(17, 'Ha ridotto il tempo dedicato al lavoro o ad altre attività', self::YES_NO, [0, 100], $emotional),
            self::coded(18, 'Ha reso meno di quanto avrebbe voluto', self::YES_NO, [0, 100]),
            self::coded(19, 'Ha avuto un calo di concentrazione sul lavoro o in altre attività', self::YES_NO, [0, 100]),
            self::coded(20, 'Nelle ultime quattro settimane, in che misura la Sua salute fisica o il Suo stato emotivo hanno interferito con le normali attività sociali con la famiglia, gli amici, i vicini di casa i gruppi di cui fa parte?', ['Per nulla', 'Leggermente', 'Un po’', 'Molto', 'Moltissimo'], self::FIVE_DOWN),
            self::coded(21, 'Quanto dolore fisico ha provato nelle ultime quattro settimane?', ['Nessuno', 'Molto lieve', 'Lieve', 'Moderato', 'Forte', 'Molto forte'], self::SIX_DOWN),
            self::coded(22, 'Nelle ultime quattro settimane, in che misura il dolore L’ha ostacolata nel lavoro che svolge abitualmente, sia in casa sia fuori?', ['Per nulla', 'Molto poco', 'Un po’', 'Molto', 'Moltissimo'], self::FIVE_DOWN),
            self::coded(23, 'Vivace e brillante?', self::TIME, self::SIX_DOWN, $feelings),
            self::coded(24, 'Molto agitato?', self::TIME, self::SIX_UP),
            self::coded(25, 'Così giù di morale che niente avrebbe potuto tirarla su?', self::TIME, self::SIX_UP),
            self::coded(26, 'Calmo e sereno?', self::TIME, self::SIX_DOWN),
            self::coded(27, 'Pieno di energia?', self::TIME, self::SIX_DOWN),
            self::coded(28, 'Scoraggiato e triste?', self::TIME, self::SIX_UP),
            self::coded(29, 'Sfinito?', self::TIME, self::SIX_UP),
            self::coded(30, 'Felice?', self::TIME, self::SIX_DOWN),
            self::coded(31, 'Stanco?', self::TIME, self::SIX_UP),
            self::coded(32, 'Nelle ultime quattro settimane, per quanto tempo la Sua salute fisica o il Suo stato emotivo hanno interferito nelle Sue attività sociali, in famiglia, con gli amici?', ['Sempre', 'Quasi sempre', 'Una parte del tempo', 'Quasi mai', 'Mai'], self::FIVE_UP),
            self::coded(33, 'Mi pare di ammalarmi un po’ più facilmente degli altri', self::TRUE_FALSE, self::FIVE_UP, $statements),
            self::coded(34, 'La mia salute è come quella degli altri', self::TRUE_FALSE, self::FIVE_DOWN),
            self::coded(35, 'Mi aspetto che la mia salute andrà peggiorando', self::TRUE_FALSE, self::FIVE_UP),
            self::coded(36, 'Godo di ottima salute', self::TRUE_FALSE, self::FIVE_DOWN),
        ];
    }

    public static function domainsNote(): ?string
    {
        return 'Punteggi da 0 a 100: più alto è il punteggio, migliore è lo stato di salute.';
    }

    public static function domains(): array
    {
        return [
            'pf' => ['label' => 'Attività fisica', 'items' => ['q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10', 'q11', 'q12']],
            'rp' => ['label' => 'Limitazioni di ruolo dovute alla salute fisica', 'items' => ['q13', 'q14', 'q15', 'q16']],
            'bp' => ['label' => 'Dolore fisico', 'items' => ['q21', 'q22']],
            'gh' => ['label' => 'Salute in generale', 'items' => ['q1', 'q33', 'q34', 'q35', 'q36']],
            'vt' => ['label' => 'Vitalità', 'items' => ['q23', 'q27', 'q29', 'q31']],
            'sf' => ['label' => 'Attività sociali', 'items' => ['q20', 'q32']],
            're' => ['label' => 'Limitazioni di ruolo dovute allo stato emotivo', 'items' => ['q17', 'q18', 'q19']],
            'mh' => ['label' => 'Salute mentale', 'items' => ['q24', 'q25', 'q26', 'q28', 'q30']],
            'ht' => ['label' => 'Cambiamento della salute rispetto a un anno fa', 'items' => ['q2']],
        ];
    }

    public static function scoreReading(): ?string
    {
        return 'Ogni dominio da 0 a 100, più alto è meglio; non c’è un punteggio totale. Confronta ogni dominio nel tempo e con i valori normativi della popolazione italiana per età e sesso (Apolone e Mosconi 1998). '
            .'Il punteggio segue le regole della RAND-36: rispetto alla versione di Ware (SF-36 v1) cambiano solo Dolore fisico e Salute in generale (risposte a intervalli uguali), con punteggi quasi identici (correlazione 0,99), quindi confrontabili con gli studi. '
            .'La minima variazione rilevante dei singoli domini cambia secondo il dominio e la popolazione; i 3 punti spesso citati valgono per gli indici sintetici fisico e mentale (PCS e MCS), che qui non si calcolano (Laucis, Hays e Bhattacharyya 2015).';
    }
}
