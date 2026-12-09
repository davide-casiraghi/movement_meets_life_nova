<?php

namespace App\Scales;

use App\Models\Scales\HagosResult;

/**
 * Copenhagen Hip and Groin Outcome Score (HAGOS), Italian version (Bisciotti GN, Corradini B,
 * Di Marzo F, "La validazione del Copenhagen Hip and Groin Outcome Score (HAGOS) in lingua
 * italiana nell'ambito del calcio"). 37 questions in six sections, with their codes (S1, D1, F1,
 * SP1, AF1, Q1). Every answer is 0 (no problems) to 4; a section is 100 - sum x 100 / highest,
 * from 0 (extreme problems) to 100 (no problems), with at most two answers missing (AF: one).
 */
class Hagos extends Scale
{
    /** 100 - answer x 25: their mean is the HAGOS score of the section (also with missing answers, replaced by the mean). */
    private const POINTS = [100, 75, 50, 25, 0];

    /** AF1 and AF2 ask what the patient can do: "Sempre" (the last) is no problem. */
    private const POINTS_ABILITY = [0, 25, 50, 75, 100];

    private const OFTEN = ['Mai', 'Raramente', 'A volte', 'Spesso', 'Sempre'];

    private const DIFFICULTY = ['Nessuna', 'Lieve', 'Moderata', 'Intensa', 'Estrema'];

    private const LEVEL = ['Nessuno', 'Lieve', 'Moderato', 'Intenso', 'Estremo'];

    private const FREQUENCY = ['Mai', 'Una volta al mese', 'Una volta alla settimana', 'Quotidianamente', 'Sempre'];

    private const SECTIONS = [
        'symptoms' => ['Sintomi', ['S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7']],
        'pain' => ['Dolore', ['D1', 'D2', 'D3', 'D4', 'D5', 'D6', 'D7', 'D8', 'D9', 'D10']],
        'function' => ['Funzionalità fisica e vita quotidiana', ['F1', 'F2', 'F3', 'F4', 'F5']],
        'sport' => ['Attività funzionali ed attività sportive e ricreative', ['SP1', 'SP2', 'SP3', 'SP4', 'SP5', 'SP6', 'SP7', 'SP8']],
        'activity' => ['Svolgimento di attività fisiche', ['AF1', 'AF2']],
        'qol' => ['Qualità di vita', ['Q1', 'Q2', 'Q3', 'Q4', 'Q5']],
    ];

    public static function key(): string
    {
        return 'hagos';
    }

    public static function name(): string
    {
        return 'Copenhagen Hip and Groin Outcome Score (HAGOS)';
    }

    public static function category(): string
    {
        return 'Arto inferiore';
    }

    public static function subcategory(): string
    {
        return 'Anca';
    }

    public static function assesses(): string
    {
        return 'Dolore d’anca o inguine';
    }

    public static function population(): string
    {
        return 'Giovani (>18 anni) fino a mezza età';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 10 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario per il dolore d\'anca e d\'inguine nei giovani e negli adulti fisicamente attivi (es. pubalgia, conflitto femoro-acetabolare). Sei sezioni: sintomi, dolore, funzione nella vita quotidiana, funzione nello sport e nelle attività ricreative, partecipazione all\'attività fisica, qualità di vita.'
            ."\n\n".'Ogni sezione va da 0 (problema estremo) a 100 (nessun problema); non c\'è un punteggio totale.'
            ."\n\n".'Versione italiana validata nel calcio: Bisciotti, Corradini, Di Marzo.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return HagosResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Questo questionario ci sarà utile per effettuare una valutazione del suo problema a livello della sua anca e/o della sua regione inguinale. '
            .'Le risposte debbono essere inerenti alla funzionalità della sua anca e/o della zona inguinale durante la settimana precedente alla formulazione del suddetto questionario. '
            .'Queste informazioni ci aiuteranno a valutare il suo stato di salute e ci permetteranno di capire come lei sia in grado di svolgere le sue attività di vita quotidiana. '
            .'La preghiamo pertanto di rispondere ad ogni domanda barrando l\'apposita casella. Occorre barrare una sola casella per ogni risposta. '
            .'Se una domanda non riguarda una situazione che la coinvolge personalmente, oppure ciò che è stato richiesto non si è verificato nella scorsa settimana, '
            .'la preghiamo di esprimere la sua "ipotesi migliore", in modo da avere comunque una valutazione la più accurata possibile in rapporto alla domanda formulata.';
    }

    public static function questions(): array
    {
        $items = [
            ['S1', 'Sente fastidio all\'anca e/o all\'inguine?', self::OFTEN,
                'Sintomi. Risponda a queste domande considerando i sintomi e le difficoltà incontrate a carico della sua anca e/o dell’inguine durante le attività fisiche svolte la scorsa settimana.'],
            ['S2', 'Sente un clic o qualsiasi altro tipo di rumore a livello dell’anca e/o all\'inguine?', self::OFTEN],
            ['S3', 'Ha difficoltà a distendere le gambe lateralmente?', self::DIFFICULTY],
            ['S4', 'Ha difficoltà a camminare con passi ben allungati?', self::DIFFICULTY],
            ['S5', 'Avverte delle improvvise fitte od un forte dolore all’anca e/o all\'inguine?', self::DIFFICULTY],
            ['S6', 'Che livello di rigidità avverte al momento del risveglio al mattino all’anca e/o all’inguine?', self::LEVEL,
                'Rigidità. Le seguenti domande riguardano le sensazioni di rigidità che ha avvertito durante la scorsa settimana a livello dell’anca e/o all\'inguine. La rigidità è una sensazione di limitazione o di lentezza nell\'eseguire un semplice movimento a livello dell’anca e/o dell’inguine.'],
            ['S7', 'Che livello di rigidità avverte all’anca e/o all’inguine dopo aver assunto una posizione seduta, sdraiata o di riposo nel corso della giornata?', self::LEVEL],
            ['D1', 'Quante volte prova dolore all’anca e/o all\'inguine?', self::FREQUENCY,
                'Dolore. Le seguenti domande riguardano il livello di dolore percepito a livello dell’anca e/o dell’inguine che lei generalmente prova.'],
            ['D2', 'Quanto spesso avverte dolore in aree del corpo diverse dall’anca e/o dall’inguine che ritiene comunque possano essere una conseguenza dei suoi problemi all\'anca e/o all’inguine?', self::FREQUENCY],
            ['D3', 'Estendendo l\'anca completamente', self::LEVEL,
                'Le seguenti domande riguardano il livello di dolore percepito a livello della sua anca e/o dell’inguine che ha provato durante la scorsa settimana. Che livello di dolore all\'anca e/o all’inguine ha provato durante le seguenti attività?'],
            ['D4', 'Flettendo completamente l\'anca', self::LEVEL],
            ['D5', 'Salendo o scendendo le scale', self::LEVEL],
            ['D6', 'Di notte, mentre riposa a letto (dolore che disturba od impedisce il sonno)', self::LEVEL],
            ['D7', 'Seduto o sdraiato', self::LEVEL],
            ['D8', 'In piedi', self::LEVEL],
            ['D9', 'Camminando su di una superficie rigida (asfalto, cemento, ecc)', self::LEVEL],
            ['D10', 'Camminando su una superficie irregolare', self::LEVEL],
            ['F1', 'Salendo le scale', self::LEVEL,
                'Funzionalità fisica e vita quotidiana. Le seguenti domande riguardano la sua funzionalità fisica. Per ciascuna delle seguenti attività la preghiamo d’indicare il grado di difficoltà, da imputarsi ai suoi problemi all’inguine od all’anca, che lei ha avvertito nella scorsa settimana.'],
            ['F2', 'Chinandosi, ad esempio per raccogliere qualcosa da terra', self::LEVEL],
            ['F3', 'Entrando ed uscendo dall\'auto', self::LEVEL],
            ['F4', 'A letto (girandosi o mantenendo la stessa posizione dell\'anca per lungo tempo)', self::LEVEL],
            ['F5', 'Facendo dei lavori domestici (lavare i pavimenti, passare l\'aspirapolvere, spostare oggetti pesanti)', self::LEVEL],
            ['SP1', 'Effettuando un piegamento sulle gambe', self::LEVEL,
                'Attività funzionali ed attività sportive e ricreative. Le seguenti domande riguardano la sua funzionalità fisica nel compiere attività d’impegno elevato. Risponda ad ogni domanda barrando l\'apposita casella. '
                .'Se la domanda non riguarda un caso da lei vissuto nella scorsa settimana, la preghiamo di scegliere la risposta che più si avvicina alla sua sensazione. '
                .'Le risposte dovrebbero considerare il grado di difficoltà da lei riscontrato durante lo svolgimento delle seguenti attività, svolte nella scorsa settimana, in rapporto ai suoi problemi a livello dell\'anca e/o dell’inguine.'],
            ['SP2', 'Correndo', self::LEVEL],
            ['SP3', 'Ruotando e spostando il peso su una sola gamba', self::LEVEL],
            ['SP4', 'Camminando su una superficie irregolare', self::LEVEL],
            ['SP5', 'Correndo il più velocemente possibile', self::LEVEL],
            ['SP6', 'Portando la gamba con forza in avanti e/o di lato', self::LEVEL],
            ['SP7', 'Effettuando violenti movimenti improvvisi che coinvolgono un rapido gioco di gambe, come ad esempio effettuando accelerazioni, decelerazioni o cambi di direzione.', self::LEVEL],
            ['SP8', 'Effettuando movimenti durante i quali si distende la gamba in una posizione abdotta (come ad esempio quando si posiziona la gamba il più lontano possibile dal corpo)', self::LEVEL],
            ['AF1', 'E\' in grado di eseguire le sue attività fisiche preferite per tutto il tempo da lei desiderato?', self::OFTEN,
                'Svolgimento di attività fisiche. Le seguenti domande riguardano le sue capacità di svolgere le sue attività fisiche preferite. Per attività fisiche si intendono sia le attività sportive, sia tutte le altre forme di attività che comportano un affaticamento od un impegno fisico di un certo livello. '
                .'Nel rispondere a queste domande dovrà tenere in considerazione il livello di esecuzione delle attività fisiche da lei effettuate durante la scorsa settimana sempre in rapporto al suo problema all\'anca e/o all’inguine.', self::POINTS_ABILITY],
            ['AF2', 'E\' in grado di svolgere le sue attività fisiche preferite ad un livello di prestazione/esecuzione normale?', self::OFTEN, null, self::POINTS_ABILITY],
            ['Q1', 'Quanto spesso lei è consapevole del suo problema all\'anca e/o inguine?', ['Mai', 'Mensilmente', 'Settimanalmente', 'Quotidianamente', 'Costantemente'], 'Qualità di vita'],
            ['Q2', 'Ha modificato il suo stile di vita per evitare attività potenzialmente dannose per la sua anca e/o inguine?', ['Per niente', 'Lievemente', 'Moderatamente', 'Gravemente', 'Totalmente']],
            ['Q3', 'In generale, quanta difficoltà riscontra con il suo problema all\'anca e/o inguine?', ['Nessuna', 'Lieve', 'Moderata', 'Grave', 'Estrema']],
            ['Q4', 'Il problema all\'anca e/o all’inguine influisce in modo negativo sul suo umore?', self::OFTEN],
            ['Q5', 'Si sente limitato a causa del suo problema all\'anca e/o all’inguine?', self::OFTEN],
        ];

        return array_map(fn (array $item, int $index) => ['key' => strtolower($item[0]), 'code' => $item[0]]
            + self::coded($index + 1, $item[1], $item[2], $item[4] ?? self::POINTS, $item[3] ?? null), $items, array_keys($items));
    }

    public static function domains(): array
    {
        return array_map(fn (array $section) => [
            'label' => $section[0].' ('.$section[1][0].'-'.end($section[1]).')',
            'items' => array_map('strtolower', $section[1]),
            // At most two answers missing (AF, of two questions: one).
            'min' => count($section[1]) - 2,
        ], self::SECTIONS);
    }

    public static function domainsNote(): ?string
    {
        return 'Ogni sezione da 0 (problema estremo) a 100 (nessun problema): 100 − (somma delle risposte, da 0 a 4, × 100 / punteggio massimo della sezione). Si calcola con al massimo 2 risposte mancanti (AF: 1), sostituite dalla media della sezione.';
    }

    public static function scoreReading(): ?string
    {
        return 'Ogni sezione da 0 a 100, più alto è meglio. Minima variazione rilevabile per il singolo paziente: da circa 18 a 34 punti, secondo la sezione (Thorborg et al. 2011): variazioni più piccole possono essere errore di misura. Una minima variazione clinicamente rilevante (MCID) non è stabilita.';
    }
}
