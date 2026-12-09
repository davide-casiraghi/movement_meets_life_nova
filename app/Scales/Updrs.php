<?php

namespace App\Scales;

use App\Models\Scales\UpdrsResult;

/**
 * Unified Parkinson's Disease Rating Scale (UPDRS; Fahn S, Elton RL and members of the UPDRS
 * Development Committee, 1987), from the Italian form given by the studio: I. mentation, behaviour
 * and mood (q1-q4), II. activities of daily living (q5-q17), III. motor examination (q18-q31),
 * IV. complications of therapy (q32-q42), each 0-4 or 0-1; with the modified Hoehn and Yahr stage
 * and the modified Schwab and England ADL scale (not scored). Rated by the clinician; every item
 * is optional (e.g. part I or IV not assessed), a part's score only when all its items are rated.
 */
class Updrs extends Scale
{
    private const NO_YES = [[0, 'No'], [1, 'Sì']];

    private const PERCENT_OF_DAY = [
        [1, '1-25% della giornata'],
        [2, '26-50% della giornata'],
        [3, '51-75% della giornata'],
        [4, '76-100% della giornata'],
    ];

    /** Items 23-26 of the motor examination. */
    private const SPEED = [
        [0, 'Normale'],
        [1, 'Lieve rallentamento e/o riduzione in ampiezza'],
        [2, 'Moderata difficoltà. Si stanca prematuramente. Può avere occasionali arresti nel movimento'],
        [3, 'Grave difficoltà. Frequente esitazione nell’iniziare i movimenti o arresti nel corso del movimento'],
        [4, 'Può eseguire a malapena il compito'],
    ];

    public static function key(): string
    {
        return 'updrs';
    }

    public static function name(): string
    {
        return 'Unified Parkinson’s Disease Rating Scale (UPDRS)';
    }

    public static function category(): string
    {
        return 'Neurologia';
    }

    public static function subcategory(): string
    {
        return 'Parkinson';
    }

    public static function assesses(): string
    {
        return 'Gravità della malattia di Parkinson: capacità cognitive e umore, attività della vita quotidiana, esame motorio, complicazioni della terapia';
    }

    public static function population(): string
    {
        return 'Malattia di Parkinson e parkinsonismi';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 20-30 minuti';
    }

    public static function description(): ?string
    {
        return 'Scala per la valutazione dei disordini del movimento nella malattia di Parkinson, in sei parti: I. Capacità cognitive, comportamento e umore (4 item); II. Attività della vita quotidiana (13 item, determinando la presenza di “on/off”); III. Valutazione motoria (14 item); IV. Complicazioni della terapia nell’ultima settimana (11 item: discinesie, fluttuazioni cliniche, altre complicazioni); V. Stadio di Hoehn e Yahr modificato; VI. Scala per le attività della vita quotidiana di Schwab e England, modificata.'
            ."\n\n".'Gli item delle parti I-III valgono da 0 (normale) a 4 (grave), quelli della parte IV da 0 a 4 o da 0 a 1 (no/sì): più alto = maggiore compromissione. Per ogni parte c’è il punteggio, e il totale è la somma delle parti I-IV. Lo stadio di Hoehn e Yahr e la scala di Schwab e England sono registrati a parte, senza punteggio.'
            ."\n\n".'Originale: Fahn S, Elton RL e UPDRS Development Committee, 1987. È stata poi aggiornata dalla MDS-UPDRS (Goetz et al., 2008).';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return UpdrsResult::class;
    }

    public static function therapistOnly(): bool
    {
        return true;
    }

    public static function questions(): array
    {
        $item = fn (int $number, string $text, array $options, ?string $hint = null, ?string $section = null) => ['optional' => true, 'hint' => $hint, 'section' => $section] + self::choice($number, $text, $options);

        return [
            $item(1, 'Deterioramento mentale', [
                [0, 'Nessuno'],
                [1, 'Lieve. Difficoltà nel ricordare alcuni eventi e nessun altro problema'],
                [2, 'Moderato deficit di memoria, con disorientamento e moderata difficoltà nell’affrontare i problemi complessi. Lieve ma definita compromissione del funzionamento a casa con occasionale necessità di essere stimolato'],
                [3, 'Grave deficit di memoria con disorientamento nel tempo e spesso nello spazio. Grave compromissione nella gestione dei problemi'],
                [4, 'Grave perdita di memoria con mantenimento del solo orientamento rispetto alle persone. Richiede consistente aiuto per l’assistenza personale. Non può essere lasciato da solo'],
            ], section: 'I. Capacità cognitive, comportamento e umore'),
            $item(2, 'Disordini del pensiero (dovuti a demenza o intossicazione da farmaci)', [
                [0, 'Nessuno'],
                [1, 'Sogni vividi'],
                [2, 'Allucinazioni “benigne” con mantenimento della consapevolezza'],
                [3, 'Allucinazioni o deliri da occasionali a frequenti; mancanza di consapevolezza; possono interferire con le attività della vita quotidiana'],
                [4, 'Allucinazioni, deliri o psicosi florida persistenti. Non è in grado di badare a se stesso'],
            ]),
            $item(3, 'Depressione', [
                [0, 'Assente'],
                [1, 'Periodi di tristezza e di senso di colpa superiori al normale, mai persistenti per giorni o settimane'],
                [2, 'Depressione persistente (1 settimana o più)'],
                [3, 'Depressione persistente con sintomi vegetativi (insonnia, anoressia, perdita di peso, perdita di interessi)'],
                [4, 'Depressione persistente con sintomi vegetativi, presenza di pensieri o intento suicida'],
            ]),
            $item(4, 'Motivazioni/iniziativa', [
                [0, 'Normali'],
                [1, 'Meno determinato del solito; più passivo'],
                [2, 'Perdita di iniziativa o disinteresse per le attività non di routine'],
                [3, 'Perdita di iniziativa o disinteresse per le attività quotidiane'],
                [4, 'Catatonico, completa perdita di motivazioni'],
            ]),

            $item(5, 'Linguaggio', [
                [0, 'Normale'],
                [1, 'Lievemente compromesso. Nessuna difficoltà ad essere compreso'],
                [2, 'Moderatamente compromesso. Talvolta gli viene chiesto di ripetere delle frasi'],
                [3, 'Gravemente compromesso. Gli viene chiesto spesso di ripetere delle frasi'],
                [4, 'Incomprensibile per la maggior parte del tempo'],
            ], section: 'II. Attività della vita quotidiana (Determinare la presenza di “on/off”)'),
            $item(6, 'Salivazione', [
                [0, 'Normale'],
                [1, 'Lieve ma presente eccesso di saliva; possibile minima perdita di saliva di notte'],
                [2, 'Moderato eccesso di saliva; possibile minima perdita di saliva'],
                [3, 'Netto eccesso di saliva con una certa perdita di bava'],
                [4, 'Grave perdita di bava, richiede l’uso costante di un fazzoletto'],
            ]),
            $item(7, 'Deglutizione', [
                [0, 'Normale'],
                [1, 'Rari problemi di deglutizione'],
                [2, 'Occasionali problemi di deglutizione'],
                [3, 'Richiede cibi semisolidi'],
                [4, 'Richiede alimentazione mediante sondino nasogastrico o gastrostomia'],
            ]),
            $item(8, 'Scrittura', [
                [0, 'Normale'],
                [1, 'Lievemente rallentata o più piccola'],
                [2, 'Moderatamente rallentata o più piccola; tutte le parole sono leggibili'],
                [3, 'Gravemente compromessa; non tutte le parole sono leggibili'],
                [4, 'La maggior parte delle parole non è leggibile'],
            ]),
            $item(9, 'Tagliare cibi e usare utensili', [
                [0, 'Normale'],
                [1, 'Talvolta lento e goffo, ma non necessita di aiuto'],
                [2, 'Può tagliare la maggior parte dei cibi, anche se è lento e impacciato; richiede un po’ di aiuto'],
                [3, 'Il cibo deve essere tagliato da altri, ma può mangiare da solo lentamente'],
                [4, 'Deve essere imboccato'],
            ]),
            $item(10, 'Vestirsi', [
                [0, 'Normale'],
                [1, 'Un po’ rallentato, ma non richiede aiuto'],
                [2, 'Richiede occasionalmente aiuto per allacciare i bottoni e infilare le maniche'],
                [3, 'Richiede considerevole aiuto, ma riesce a fare alcune cose da solo'],
                [4, 'Completamente dipendente'],
            ]),
            $item(11, 'Igiene', [
                [0, 'Normale'],
                [1, 'Un po’ rallentato ma non ha bisogno di aiuto'],
                [2, 'Necessita di aiuto per fare la doccia o il bagno, oppure è molto rallentato nell’igiene personale'],
                [3, 'Richiede assistenza per lavarsi, pulirsi i denti, pettinarsi o andare in bagno'],
                [4, 'Cateterizzato o altri aiuti meccanici'],
            ]),
            $item(12, 'Girarsi nel letto e aggiustare le coperte', [
                [0, 'Normale'],
                [1, 'Un po’ rallentato e goffo, ma non ha bisogno di aiuto'],
                [2, 'Può girarsi o aggiustare le coperte da solo ma con grande difficoltà'],
                [3, 'Può iniziare il movimento, ma non girarsi da solo'],
                [4, 'Completa dipendenza'],
            ]),
            $item(13, 'Cadute (non correlate a fenomeni di freezing)', [
                [0, 'Nessuna'],
                [1, 'Rare'],
                [2, 'Talvolta cade, meno di una volta al giorno'],
                [3, 'Cade in media una volta al giorno'],
                [4, 'Cade più di una volta al giorno'],
            ]),
            $item(14, 'Freezing durante la marcia', [
                [0, 'Mai'],
                [1, 'Raramente mentre cammina; può avere esitazione all’inizio della deambulazione'],
                [2, 'Occasionalmente freezing quando cammina'],
                [3, 'Freezing frequenti. Talvolta cade in occasione di freezing'],
                [4, 'Frequenti cadute in occasione di freezing'],
            ]),
            $item(15, 'Marcia', [
                [0, 'Normale'],
                [1, 'Lieve difficoltà. Può non presentare il pendolamento o può tendere a trascinare le gambe'],
                [2, 'Moderata difficoltà, ma richiede poca o niente assistenza'],
                [3, 'Gravi difficoltà, richiede assistenza'],
                [4, 'Non riesce a camminare, neppure se aiutato'],
            ]),
            $item(16, 'Tremore', [
                [0, 'Assente'],
                [1, 'Lieve ed infrequente'],
                [2, 'Moderato; disturbante per il paziente'],
                [3, 'Grave; interferisce con molte attività'],
                [4, 'Marcato; interferisce con la maggior parte delle attività'],
            ]),
            $item(17, 'Disturbi sensoriali correlati al parkinsonismo', [
                [0, 'Nessuno'],
                [1, 'Occasionalmente riferisce intorpidimento, formicolii o lieve dolore'],
                [2, 'Frequentemente riferisce intorpidimento, formicolii o lieve dolore'],
                [3, 'Frequenti sensazioni dolorose'],
                [4, 'Dolore estremamente vivo'],
            ]),

            $item(18, 'Linguaggio', [
                [0, 'Normale'],
                [1, 'Lieve perdita di espressione, dizione e/o volume'],
                [2, 'Monotono, abburattato ma comprensibile; deficit moderato'],
                [3, 'Compromissione grave, difficile da capire'],
                [4, 'Inintelligibile'],
            ], section: 'III. Valutazione motoria'),
            $item(19, 'Espressione facciale', [
                [0, 'Normale'],
                [1, 'Minima ipomimia, potrebbe essere una normale faccia inespressiva'],
                [2, 'Lieve ma decisamente anormale diminuzione dell’espressione facciale'],
                [3, 'Ipomimia moderata; labbra talvolta socchiuse'],
                [4, 'Grave e completa perdita dell’espressione facciale; labbra socchiuse di circa 5 mm o più'],
            ]),
            $item(20, 'Tremore a riposo', [
                [0, 'Assente'],
                [1, 'Lieve e infrequente'],
                [2, 'Di ampiezza moderata e persistente. Oppure di ampiezza moderata, ma solo intermittente'],
                [3, 'Di ampiezza moderata e presente per la maggior parte del tempo'],
                [4, 'Di ampiezza marcata e presente per la maggior parte del tempo'],
            ]),
            $item(21, 'Tremore alle mani, cinetico o posturale', [
                [0, 'Assente'],
                [1, 'Lieve; presente durante l’azione'],
                [2, 'Moderato in ampiezza, presente durante l’azione'],
                [3, 'Moderato in ampiezza, presente con la postura e durante l’azione'],
                [4, 'Grave in ampiezza; interferisce con l’alimentazione'],
            ]),
            $item(22, 'Rigidità', [
                [0, 'Assente'],
                [1, 'Lieve o presente solo quando indotta dai movimenti'],
                [2, 'Da lieve a moderata'],
                [3, 'Grave, ma si può ottenere facilmente l’intera escursione dei movimenti'],
                [4, 'Grave, difficile da ottenere la totale escursione dei movimenti'],
            ], 'Valutata sul movimento passivo delle articolazioni maggiori con il paziente rilassato e in posizione seduta. Ignorare la troclea.'),
            $item(23, 'Destrezza digitale', self::SPEED, 'Il paziente percuote il pollice con l’indice in rapida successione con la più ampia ampiezza possibile, ciascuna mano separatamente.'),
            $item(24, 'Movimenti delle mani', self::SPEED, 'Il paziente apre e chiude in rapida successione con la maggiore ampiezza possibile, ciascuna mano separatamente.'),
            $item(25, 'Movimenti rapidi alternanti delle mani', self::SPEED, 'Movimenti di pronazione-supinazione delle mani, verticalmente ed orizzontalmente, con la massima ampiezza possibile, entrambe le mani simultaneamente.'),
            $item(26, 'Agilità dei piedi', self::SPEED, 'Il paziente seduto batte il calcagno sul terreno in rapida successione, alzando l’intero arto di almeno 7 cm.'),
            $item(27, 'Alzarsi da una sedia', [
                [0, 'Normale'],
                [1, 'Lento; oppure può essere necessario più di un tentativo'],
                [2, 'Si spinge utilizzando i braccioli della sedia'],
                [3, 'Tende a cadere indietro e può essere costretto a tentare più di una volta, ma riesce ad alzarsi senza aiuto'],
                [4, 'Incapace di alzarsi senza aiuto'],
            ], 'Il paziente cerca di alzarsi da una sedia di legno o metallo con schienale diritto, tenendo le braccia incrociate sul petto.'),
            $item(28, 'Postura', [
                [0, 'Normalmente eretta'],
                [1, 'Non del tutto eretto, atteggiamento lievemente camptocormico; può essere normale per una persona anziana'],
                [2, 'Atteggiamento moderatamente camptocormico, decisamente anormale; può essere lievemente inclinato da una parte'],
                [3, 'Atteggiamento gravemente camptocormico con cifosi; può essere modicamente inclinato da una parte'],
                [4, 'Flessione marcata con postura estremamente anormale'],
            ]),
            $item(29, 'Marcia', [
                [0, 'Normale'],
                [1, 'Cammina lentamente, può trascinarsi in piccoli passi, ma non c’è festinazione e propulsione'],
                [2, 'Cammina con difficoltà ma richiede poca o nessuna assistenza; possono essere presenti festinazione, piccoli passi o propulsione'],
                [3, 'Grave deficit della marcia che richiede assistenza'],
                [4, 'Non può camminare neppure con assistenza'],
            ]),
            $item(30, 'Stabilità posturale', [
                [0, 'Normale'],
                [1, 'Retropulsione con recupero'],
                [2, 'Assenza di riflesso posturale; cadrebbe se non fosse tenuto dall’esaminatore'],
                [3, 'Molto instabile; tende a perdere l’equilibrio spontaneamente'],
                [4, 'Incapace di stare in piedi senza aiuto'],
            ], 'Risposta alla spinta posteriore improvvisa ottenuta mentre il paziente è in piedi con gli occhi aperti e i piedi leggermente distanziati. Il paziente viene avvisato.'),
            $item(31, 'Bradicinesia ed ipocinesia', [
                [0, 'Nessuna'],
                [1, 'Minima lentezza, può essere normale per alcune persone; l’ampiezza può essere ridotta'],
                [2, 'Lieve grado di lentezza e povertà di movimenti che è decisamente anormale, oppure una certa riduzione di ampiezza'],
                [3, 'Moderata lentezza, povertà o scarsa ampiezza di movimenti'],
                [4, 'Marcata lentezza, povertà o scarsa ampiezza di movimenti'],
            ], 'Lentezza, esitazione, diminuita oscillazione delle braccia, diminuita ampiezza e povertà di movimenti in generale.'),

            $item(32, 'Durata: durata percentuale rispetto al tempo di veglia', [[0, 'Non presenti'], ...self::PERCENT_OF_DAY], 'Informazione anamnestica.', 'IV. Complicazioni della terapia (nell’ultima settimana) – A. Discinesie'),
            $item(33, 'Disabilità: quanto sono invalidanti le discinesie?', [
                [0, 'Nessuna disabilità'],
                [1, 'Lieve disabilità'],
                [2, 'Moderata disabilità'],
                [3, 'Grave disabilità'],
                [4, 'Disabilità completa'],
            ], 'Informazione anamnestica; può essere modificata in base all’osservazione in ambulatorio.'),
            $item(34, 'Discinesie dolorose: quanto sono dolorose le discinesie?', [
                [0, 'Non sono dolorose'],
                [1, 'Lievemente dolorose'],
                [2, 'Moderatamente dolorose'],
                [3, 'Gravemente dolorose'],
                [4, 'Marcatamente dolorose'],
            ]),
            $item(35, 'Presenza di distonie mattutine', self::NO_YES, 'Informazione anamnestica.'),
            $item(36, 'Presenza di periodi “off” prevedibili in relazione al momento di somministrazione delle dosi del farmaco?', self::NO_YES, section: 'B. Fluttuazioni cliniche'),
            $item(37, 'Presenza di periodi “off” imprevedibili in relazione al momento di somministrazione delle dosi del farmaco?', self::NO_YES),
            $item(38, 'Vi sono periodi “off” che sopraggiungono improvvisamente, p.es. nel corso di pochi secondi?', self::NO_YES),
            $item(39, 'Qual è in media la percentuale di periodi “off” nel corso della giornata?', [[0, 'Assenti'], ...self::PERCENT_OF_DAY]),
            $item(40, 'Il paziente lamenta anoressia, nausea o vomito?', self::NO_YES, section: 'C. Altre complicazioni'),
            $item(41, 'Il paziente ha disturbi del sonno, p.es., insonnia o ipersonnia?', self::NO_YES),
            $item(42, 'Il paziente ha ipotensione ortostatica sintomatica?', self::NO_YES),

            ['optional' => true, 'section' => 'V. Stadio di Hoehn e Yahr modificato', 'stacked' => true] + self::detail('hoehn_yahr', 'Stadio', [
                '0' => 'Stadio 0 – Nessun segno di malattia',
                '1' => 'Stadio 1 – Malattia unilaterale',
                '1.5' => 'Stadio 1,5 – Coinvolgimento unilaterale più assiale',
                '2' => 'Stadio 2 – Malattia bilaterale, senza compromissione dell’equilibrio',
                '2.5' => 'Stadio 2,5 – Malattia bilaterale lieve con recupero al test di spinta',
                '3' => 'Stadio 3 – Malattia bilaterale da lieve a moderata; presenza di instabilità posturale; fisicamente indipendente',
                '4' => 'Stadio 4 – Grave disabilità; ancora in grado di camminare o sedersi senza assistenza',
                '5' => 'Stadio 5 – Costretto alla sedia a rotelle o a letto se non aiutato',
            ]),
            ['optional' => true, 'section' => 'VI. Scala per le attività della vita quotidiana di Schwab e England, modificata', 'stacked' => true] + self::detail('schwab_england', 'Percentuale', [
                '100' => '100% – Completamente indipendente. In grado di svolgere tutte le attività importanti senza rallentamento, difficoltà, o compromissione. Essenzialmente normale. Non consapevole di difficoltà',
                '90' => '90% – Completamente indipendente. In grado di svolgere tutte le attività importanti con un minimo rallentamento, difficoltà, o compromissione. Può essere necessario il doppio del tempo. Inizia ad essere consapevole della presenza di difficoltà',
                '80' => '80% – Completamente indipendente nella maggior parte delle attività. È necessario il doppio del tempo. Consapevole delle difficoltà e del rallentamento',
                '70' => '70% – Non completamente indipendente. Discreta difficoltà con alcune attività importanti. Per alcune di esse può essere necessario un tempo da tre a quattro volte superiore. Deve trascorrere un’ampia parte del giorno nelle attività importanti',
                '60' => '60% – Una certa dipendenza. Può fare la maggior parte delle cose importanti, ma in modo estremamente lento e con molto sforzo. Errori; alcune attività sono impossibili',
                '50' => '50% – Più dipendente. Aiuto con metà delle attività, più lento, ecc. Difficoltà con tutto',
                '40' => '40% – Molto dipendente. Può partecipare a tutte le attività, ma riesce a farne poche da solo',
                '30' => '30% – Con sforzo, talvolta fa alcune cose da solo o le inizia. È necessario molto aiuto',
                '20' => '20% – Niente da solo. Può fornire un minimo aiuto in alcune attività. Gravemente invalido',
                '10' => '10% – Totalmente dipendente. Completamente invalido',
                '0' => '0% – Assenza di funzionamento di funzioni vegetative come deglutizione, retto e vescica. Costretto a letto',
            ]),
        ];
    }

    public static function domains(): array
    {
        $items = fn (int $from, int $to) => array_map(fn (int $n) => 'q'.$n, range($from, $to));

        return [
            'mentation' => ['label' => 'I. Capacità cognitive, comportamento e umore', 'items' => $items(1, 4), 'sum' => true, 'min' => 4],
            'adl' => ['label' => 'II. Attività della vita quotidiana', 'items' => $items(5, 17), 'sum' => true, 'min' => 13],
            'motor' => ['label' => 'III. Valutazione motoria', 'items' => $items(18, 31), 'sum' => true, 'min' => 14],
            'complications' => ['label' => 'IV. Complicazioni della terapia', 'items' => $items(32, 42), 'sum' => true, 'min' => 11],
        ];
    }

    public static function showTotal(): bool
    {
        return true;
    }

    public static function domainsNote(): ?string
    {
        return 'Più alto = maggiore compromissione. Il punteggio di una parte compare quando tutti i suoi item sono valutati.';
    }

    public static function totalNote(): ?string
    {
        return 'Somma degli item valutati delle parti I-IV (da 0 a 147). Lo stadio di Hoehn e Yahr e la scala di Schwab e England non entrano nel totale.';
    }

    public static function therapistNote(): ?string
    {
        return 'In questo modulo gli item 20-26 della valutazione motoria (tremore, rigidità, movimenti delle dita, delle mani e dei piedi) hanno un solo punteggio, mentre nella UPDRS originale si valutano per ogni distretto (volto, arti destri e sinistri): il punteggio della parte III è quindi più basso e non va confrontato direttamente con la letteratura.'
            ."\n\n".'Item 22: “Ignorare la troclea” è la traduzione del modulo; nell’originale inglese è “ignore cogwheeling”, cioè ignorare il fenomeno della ruota dentata.';
    }

    public static function scoreReading(): ?string
    {
        return 'Più alto = compromissione maggiore. Variazione clinicamente rilevante (Shulman et al. 2010): totale delle parti I-III, minima 4,3 punti, moderata 9,1, grande 17,1; parte III (motoria), minima 2,5, moderata 5,2, grande 10,8.';
    }
}
