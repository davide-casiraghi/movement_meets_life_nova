<?php

namespace App\Scales;

use App\Models\Scales\FuglMeyerResult;

/**
 * Fugl-Meyer Assessment (Fugl-Meyer AR et al., Scand J Rehabil Med 1975), from the Italian form
 * given by the studio: joint range of motion and joint pain (22 movements each), sensation,
 * balance, motor function of the upper limb (patient seated) and of the lower limb; every item
 * 0-2 (the reflexes 0 or 2). Total 0-226, with the score of each part and the motor score
 * (upper + lower limb, 0-100). Rated by the physiotherapist; every item is optional, a part's
 * score only when all its items are rated.
 */
class FuglMeyer extends Scale
{
    /** The 22 movements of range of motion and joint pain, as on the form. */
    private const JOINTS = [
        'Spalla flessione', 'Spalla abduzione a 90°', 'Spalla rotazione esterna', 'Spalla rotazione interna',
        'Gomito flessione', 'Gomito estensione', 'Polso flessione', 'Polso estensione',
        'Dita flessione', 'Dita estensione', 'Avambraccio pronazione', 'Avambraccio supinazione',
        'Anca flessione', 'Anca abduzione 90°', 'Anca rotazione esterna', 'Anca rotazione interna',
        'Ginocchio flessione', 'Ginocchio estensione', 'Caviglia flessione dorsale', 'Caviglia flessione plantare',
        'Piede pronazione', 'Piede supinazione',
    ];

    private const RANGE = [
        [0, 'Solo movimenti con ampiezza di pochi gradi'],
        [1, 'Ridotta ampiezza del movimento alla mobilizzazione passiva'],
        [2, 'Normale ampiezza del movimento alla mobilizzazione passiva'],
    ];

    private const PAIN = [
        [0, 'Dolore intenso alla fine del movimento o durante il movimento'],
        [1, 'Dolore moderato'],
        [2, 'Assenza di dolore'],
    ];

    private const TOUCH = [[0, 'Anestesia'], [1, 'Iperestesia/disestesia'], [2, 'Normale']];

    private const POSITION = [
        [0, 'Sensazione assente'],
        [1, '3/4 delle risposte sono corrette, ma vi è notevole differenza con l’arto sano'],
        [2, 'Tutte le risposte sono corrette, nessuna o poca differenza con l’arto sano'],
    ];

    private const REFLEX = [[0, 'Assente'], [2, 'Presente']];

    private const SYNERGY = [[0, 'Non possibile'], [1, 'Possibile parzialmente'], [2, 'Possibile']];

    private const HYPERREFLEXIA = [
        [0, 'Almeno 2 dei 3 riflessi sono molto vivaci'],
        [1, '1 riflesso è molto vivace o almeno 2 sono vivaci'],
        [2, 'Non più di 1 riflesso vivace e nessuno molto vivace'],
    ];

    private const ONE_LEG = [
        [0, 'Non può essere mantenuta per più di 1-2 secondi'],
        [1, 'Mantiene la posizione con equilibrio per 4-9”'],
        [2, 'Mantiene la posizione con equilibrio per più di 10”'],
    ];

    private const WRIST_STABILITY = [
        [0, 'Il pz. non può flettere il polso dorsalmente fino a 15°'],
        [1, 'Avviene la dorsiflessione ma non contro resistenza'],
        [2, 'La posizione è mantenuta contro una certa (modesta) resistenza'],
    ];

    private const WRIST_MOVEMENT = [
        [0, 'Assenza di movimento volontario'],
        [1, 'Il pz. non è in grado di muovere l’articolazione del polso per tutta la sua estensione'],
        [2, 'Movimento corretto'],
    ];

    private const TREMOR = [[0, 'Tremore marcato'], [1, 'Tremore modesto'], [2, 'Tremore assente']];

    private const PARTIAL = [[0, 'Assenza di movimento attivo'], [1, 'Movimento parziale'], [2, 'Movimento completo']];

    /** The first and last question of each part (see domains()). */
    private const PARTS = [
        'rom' => [1, 22], 'pain' => [23, 44], 'sensation' => [45, 56], 'balance' => [57, 63],
        'upper' => [64, 96], 'lower' => [97, 113],
    ];

    public static function key(): string
    {
        return 'fugl_meyer';
    }

    public static function name(): string
    {
        return 'Fugl-Meyer Assessment (FMA)';
    }

    public static function category(): string
    {
        return 'Neurologia';
    }

    public static function subcategory(): string
    {
        return 'Ictus';
    }

    public static function assesses(): string
    {
        return 'Recupero sensitivo-motorio dopo ictus: funzione motoria degli arti, equilibrio, sensibilità, ampiezza e dolore articolare';
    }

    public static function population(): string
    {
        return 'Pazienti con emiparesi dopo ictus';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 30-60 minuti (scala completa)';
    }

    public static function description(): ?string
    {
        return 'Valutazione del recupero sensitivo-motorio dopo ictus, basata sulle fasi di recupero di Twitchell e Brunnstrom: dai riflessi e dai movimenti in sinergia fino ai movimenti selettivi e alla coordinazione. Ogni item vale da 0 a 2 (i riflessi 0 o 2), più alto è meglio.'
            ."\n\n".'Parti: ampiezza articolare (0-44) e dolore articolare (0-44) su 22 movimenti; sensibilità tattile e propriocettiva (0-24); equilibrio (0-14); valutazione motoria dell’arto superiore (0-66) e dell’arto inferiore (0-34). Totale da 0 a 226; il punteggio motorio (arto superiore + inferiore, da 0 a 100) è il più usato.'
            ."\n\n".'Originale: Fugl-Meyer et al., Scand J Rehabil Med 1975.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return FuglMeyerResult::class;
    }

    public static function therapistOnly(): bool
    {
        return true;
    }

    public static function questions(): array
    {
        $number = 0;
        $item = function (string $text, array $options, ?string $section = null, ?string $hint = null) use (&$number) {
            return ['optional' => true, 'section' => $section, 'hint' => $hint] + self::choice(++$number, $text, $options);
        };

        $questions = [];
        foreach (self::JOINTS as $index => $joint) {
            $questions[] = $item($joint, self::RANGE, $index === 0 ? 'Ampiezza articolare (44)' : null);
        }
        foreach (self::JOINTS as $index => $joint) {
            $questions[] = $item($joint, self::PAIN, $index === 0 ? 'Dolore articolare (44)' : null);
        }

        // Sensation.
        foreach (['Braccio', 'Palmo della mano', 'Coscia', 'Pianta del piede'] as $index => $area) {
            $questions[] = $item($area, self::TOUCH, $index === 0 ? 'Sensibilità (24) – Sensibilità tattile (8)' : null);
        }
        foreach (['Spalla', 'Gomito', 'Polso', 'Pollice', 'Coscia', 'Ginocchio', 'Caviglia', 'Alluce'] as $index => $joint) {
            $questions[] = $item($joint, self::POSITION, $index === 0 ? 'Sensibilità propriocettiva (16)' : null);
        }

        // Balance.
        $parachute = [
            [0, 'Assenza di abduzione della spalla o estensione del gomito'],
            [1, 'Reazione compromessa'],
            [2, 'Reazione normale'],
        ];
        $questions[] = $item('Seduto senza sostegno', [
            [0, 'Non è in grado di rimanere seduto senza sostegno'],
            [1, 'Rimane seduto senza sostegno per meno di 5 minuti'],
            [2, 'Rimane seduto per più di 5 minuti'],
        ], 'Equilibrio (14)');
        $questions[] = $item('Reazione del paracadute dal lato sano', $parachute);
        $questions[] = $item('Reazione del paracadute dal lato leso', $parachute);
        $questions[] = $item('Stazione eretta con sostegno', [
            [0, 'Impossibilità alla stazione eretta'],
            [1, 'Stazione eretta con massimo sostegno di altri'],
            [2, 'Stazione eretta possibile per 1 min. con il minimo aiuto'],
        ]);
        $questions[] = $item('Stazione eretta senza sostegno', [
            [0, 'Impossibile senza sostegno'],
            [1, 'Possibile per meno di 1 min. o con oscillazioni'],
            [2, 'Possibile per più di 1 minuto con buon equilibrio'],
        ]);
        $questions[] = $item('Stazione eretta sul solo arto sano', self::ONE_LEG);
        $questions[] = $item('Stazione eretta sul solo arto leso', self::ONE_LEG);

        // Upper limb, patient seated.
        $questions[] = $item('Bicipite', self::REFLEX, 'Valutazione motoria arto superiore (66) – Paziente seduto – (I) Riflessi (4)');
        $questions[] = $item('Tricipite', self::REFLEX);
        foreach (['Elevazione', 'Retrazione spalla', 'Abduzione almeno 90°', 'Rotazione esterna', 'Flessione gomito', 'Supinazione avambraccio'] as $index => $movement) {
            $questions[] = $item($movement, self::SYNERGY, $index === 0 ? '(II) Sinergia in flessione (12)' : null);
        }
        foreach (['Adduzione/rotazione interna spalla', 'Estensione del gomito', 'Pronazione dell’avambraccio'] as $index => $movement) {
            $questions[] = $item($movement, self::SYNERGY, $index === 0 ? '(III) Sinergia in estensione (6)' : null);
        }
        $questions[] = $item('Mano dietro la schiena', [
            [0, 'Non movimenti specifici'],
            [1, 'La mano oltrepassa la spina iliaca anteriore'],
            [2, 'Movimento ben effettuato'],
        ], '(IV) Movimenti con sinergia complessa (6)');
        $questions[] = $item('Flessione della spalla a 90° con gomito a 0°', [
            [0, 'Immediata abduzione del braccio o flessione iniziale del gomito'],
            [1, 'Abduzione o flessione del gomito nella fase tardiva del movimento'],
            [2, 'Movimento ben eseguito'],
        ]);
        $questions[] = $item('Pronazione/supinazione dell’avambraccio con il gomito a 90° e spalla a 0°', [
            [0, 'La posizione corretta non può essere raggiunta e/o la pronazione o la supinazione sono impedite'],
            [1, 'I movimenti attivi possono essere effettuati anche se limitatamente, mentre spalla e gomito sono posizionati correttamente'],
            [2, 'Movimenti completi con corretto posizionamento della spalla e del gomito'],
        ]);
        $questions[] = $item('Abduzione della spalla a 90°, gomito a 0° e avambraccio pronato', [
            [0, 'Flessione iniziale del gomito o deviazione dell’avambraccio dalla posizione di pronazione'],
            [1, 'Movimento parziale o flessione del gomito durante il movimento o l’avambraccio non è tenuto in pronazione'],
            [2, 'Movimento ben eseguito'],
        ], '(V) Movimenti senza sinergia (6)');
        $questions[] = $item('Flessione della spalla 90°-180° e avambraccio in posizione intermedia', [
            [0, 'Flessione iniziale del gomito o abduzione della spalla'],
            [1, 'Flessione del gomito o abduzione della spalla durante il movimento di flessione della spalla'],
            [2, 'Movimento ben eseguito'],
        ]);
        $questions[] = $item('Pronazione/supinazione dell’avambraccio con gomito a 0° e spalla flessa tra 30° e 90°', [
            [0, 'I movimenti non possono essere eseguiti oppure le posizioni del gomito e della spalla non vengono raggiunte'],
            [1, 'Posizioni di gomito e spalla corrette e movimenti di pronazione e supinazione con ampiezza ridotta'],
            [2, 'Movimenti corretti'],
        ]);
        $questions[] = $item('Bicipite e/o flessore delle dita e tricipitale', self::HYPERREFLEXIA, '(VI) Riflessi (2)',
            'Questo test viene incluso solo se il pz. presenta un punteggio di 6 al punto precedente (V).');
        $questions[] = $item('Stabilità, gomito a 90°, spalla a 0°', self::WRIST_STABILITY, '(VII) Polso (10)');
        $questions[] = $item('Flessione/estensione, gomito a 90°, spalla a 0°', self::WRIST_MOVEMENT);
        $questions[] = $item('Stabilità, gomito a 0°, spalla a 30°', self::WRIST_STABILITY);
        $questions[] = $item('Flessione/estensione, gomito a 0°, spalla a 30°', self::WRIST_MOVEMENT);
        $questions[] = $item('Circonduzione', [
            [0, 'Non possibile'],
            [1, 'Movimento a scatti o circonduzione incompleta'],
            [2, 'Movimento completo e regolare'],
        ]);
        $questions[] = $item('Flessione delle dita', [
            [0, 'Nessun movimento di flessione'],
            [1, 'Flessione incompleta (confronta mano sana)'],
            [2, 'Flessione attiva completa (confronta mano sana)'],
        ], '(VIII) Mano (14)');
        $questions[] = $item('Estensione delle dita', [
            [0, 'Nessun movimento di estensione'],
            [1, 'Il pz. può rilasciare il pugno serrato volontariamente'],
            [2, 'Estensione attiva completa'],
        ]);
        $questions[] = $item('Prensione 1: articolazioni metacarpofalangee estese con articolazioni interfalangee flesse', [
            [0, 'Impossibilità ad assumere la posizione richiesta'],
            [1, 'La prensione è debole'],
            [2, 'La prensione può essere mantenuta contro una resistenza relativamente grande'],
        ]);
        $questions[] = $item('Prensione 2: si chiede al pz. di addurre il pollice, tutte le altre articolazioni a 0°', [
            [0, 'Il movimento non può essere effettuato'],
            [1, 'Il pz. riesce a tenere un pezzetto di carta tra pollice ed indice, ma lo perde con un lieve strappo'],
            [2, 'La carta viene fermamente tenuta anche con strappo'],
        ]);
        $questions[] = $item('Prensione 3: il pz. oppone il polpastrello del pollice all’indice con una matita interposta', [
            [0, 'Il movimento non può essere effettuato'],
            [1, 'Il pz. riesce a tenere la matita tra pollice ed indice, ma la perde con un lieve strappo'],
            [2, 'La matita viene fermamente tenuta anche con strappo'],
        ]);
        $questions[] = $item('Prensione 4: il pz. deve afferrare un oggetto di forma cilindrica con le superfici volari del 1° e 2° dito l’una contro l’altra', [
            [0, 'Il movimento non può essere effettuato'],
            [1, 'Il pz. riesce a tenere l’oggetto, ma lo perde con un lieve strappo'],
            [2, 'L’oggetto viene fermamente tenuto anche con strappo'],
        ]);
        $questions[] = $item('Prensione 5: prensione sferica, il pz. afferra una palla da tennis', [
            [0, 'Il movimento non può essere effettuato'],
            [1, 'Il pz. riesce a tenere la pallina in mano, ma la perde con un lieve strappo'],
            [2, 'La pallina viene fermamente tenuta anche con strappo'],
        ]);
        $questions[] = $item('Tremore', self::TREMOR, '(IX) Coordinazione-velocità (6) – Prova indice/naso, 5 ripetizioni in rapida successione');
        $questions[] = $item('Dismetria', [
            [0, 'Dismetria pronunciata o non sistematica'],
            [1, 'Dismetria modesta e sistematica'],
            [2, 'Non dismetria'],
        ]);
        $questions[] = $item('Velocità del movimento', [
            [0, 'L’attività si prolunga di 6” rispetto alla mano sana'],
            [1, 'Prolungamento di 5-6” rispetto alla mano sana'],
            [2, 'Differenza minore di 2”'],
        ]);

        // Lower limb.
        $questions[] = $item('Achilleo', self::REFLEX, 'Valutazione motoria arto inferiore (34) – Posizione supina – Riflessi');
        $questions[] = $item('Patellare', self::REFLEX);
        foreach (['Flessione dell’anca', 'Flessione del ginocchio', 'Flessione dorsale del piede'] as $index => $movement) {
            $questions[] = $item($movement, [[0, 'Non possibile'], [1, 'Movimento parziale'], [2, 'Movimento completo']], $index === 0 ? 'Sinergia in flessione' : null);
        }
        foreach (['Estensione dell’anca', 'Adduzione della coscia', 'Estensione del ginocchio', 'Flessione plantare del piede'] as $index => $movement) {
            $questions[] = $item($movement, [[0, 'Assenza di movimento'], [1, 'Movimento parziale'], [2, 'Forza muscolare quasi normale']], $index === 0 ? 'Sinergia in estensione (contro resistenza)' : null);
        }
        $questions[] = $item('Flessione del ginocchio oltre i 90°', [
            [0, 'Assenza di movimento attivo'],
            [1, 'In modesta estensione è possibile la flessione del ginocchio, ma non oltre i 90°'],
            [2, 'Flessione del ginocchio oltre i 90°'],
        ], 'Seduto (ginocchia libere dalla seggiola) – Movimenti con sinergia');
        $questions[] = $item('Flessione dorsale del piede', self::PARTIAL);
        $questions[] = $item('Flessione del ginocchio', [
            [0, 'Il ginocchio non può essere flesso senza flessione dell’anca'],
            [1, 'Il ginocchio inizia il movimento senza la flessione dell’anca, ma non raggiunge i 90° o l’anca si flette durante il movimento'],
            [2, 'Movimento completo come descritto'],
        ], 'Eretto – Movimento senza sinergia (anca a 0°)');
        $questions[] = $item('Flessione dorsale del piede', self::PARTIAL);
        $questions[] = $item('Riflessi medio plantare, patellare, achilleo', self::HYPERREFLEXIA, 'Seduto – Riflessi',
            'Se movimenti senza sinergia = 4, eseguire.');
        $questions[] = $item('Velocità di movimento', [
            [0, 'Differenza di almeno 6 sec. rispetto al lato sano'],
            [1, 'Differenza di 2-5 sec. rispetto al lato sano'],
            [2, 'Differenza minore di 2 sec.'],
        ], 'Posizione supina – Coordinazione-velocità (calcagno/ginocchio, 5 ripetizioni in rapida successione)');
        $questions[] = $item('Tremore', self::TREMOR);
        $questions[] = $item('Dismetria', [[0, 'Marcata o non sistematica'], [1, 'Moderata o sistematica'], [2, 'Assente']]);

        return $questions;
    }

    public static function domains(): array
    {
        $part = fn (string $key) => array_map(fn (int $n) => 'q'.$n, range(...self::PARTS[$key]));
        $domain = fn (string $label, array $items) => ['label' => $label, 'items' => $items, 'sum' => true, 'min' => count($items)];

        return [
            'upper' => $domain('Valutazione motoria arto superiore', $part('upper')),
            'lower' => $domain('Valutazione motoria arto inferiore', $part('lower')),
            'motor' => $domain('Punteggio motorio (arto superiore + inferiore)', [...$part('upper'), ...$part('lower')]),
            'balance' => $domain('Equilibrio', $part('balance')),
            'sensation' => $domain('Sensibilità', $part('sensation')),
            'rom' => $domain('Ampiezza articolare', $part('rom')),
            'pain' => $domain('Dolore articolare', $part('pain')),
        ];
    }

    public static function showTotal(): bool
    {
        return true;
    }

    public static function domainsNote(): ?string
    {
        return 'Più alto è meglio. Il punteggio di una parte compare quando tutti i suoi item sono valutati.';
    }

    public static function totalNote(): ?string
    {
        return 'Somma degli item valutati di tutte le parti (da 0 a 226).';
    }

    public static function therapistNote(): ?string
    {
        return 'Arto superiore, item (VI) Riflessi: si valuta solo se il punteggio della parte (V) è 6. Arto inferiore, riflessi da seduto: solo se i movimenti senza sinergia valgono 4. Nella versione originale, se la condizione non è soddisfatta l’item vale 0.'
            ."\n\n".'Nel modulo la valutazione motoria dell’arto inferiore ha le caselle sovrapposte: l’ordine qui (supino: riflessi e sinergie; seduto; eretto; seduto: riflessi; supino: coordinazione) è quello della scala originale.'
            ."\n\n".'Arto superiore, velocità del movimento: nel modulo il punteggio 1 è “prolungamento di 5-6”, mentre nell’arto inferiore e nella versione originale è “2-5 secondi”. È stato lasciato come nel modulo.'
            ."\n\n".'Riflessi da seduto dell’arto inferiore: il modulo scrive “medio plantare”; nella versione originale sono i flessori del ginocchio.';
    }

    /** Fugl-Meyer et al. (Scand J Rehabil Med 1980): the degree of the motor impairment, on the motor score (upper + lower limb, 0-100). */
    public static function interpretations(): array
    {
        return [
            ['min' => 0, 'max' => 49, 'on' => 'motor', 'label' => 'Punteggio motorio meno di 50: compromissione grave',
                'text' => 'Compromissione motoria grave (Fugl-Meyer et al. 1980).'],
            ['min' => 50, 'max' => 84, 'on' => 'motor', 'label' => 'Punteggio motorio da 50 a 84: compromissione marcata',
                'text' => 'Compromissione motoria marcata.'],
            ['min' => 85, 'max' => 94, 'on' => 'motor', 'label' => 'Punteggio motorio da 85 a 94: compromissione moderata',
                'text' => 'Compromissione motoria moderata.'],
            ['min' => 95, 'max' => 99, 'on' => 'motor', 'label' => 'Punteggio motorio da 95 a 99: compromissione lieve',
                'text' => 'Compromissione motoria lieve.'],
            ['min' => 100, 'max' => 100, 'on' => 'motor', 'label' => 'Punteggio motorio 100: nessuna compromissione',
                'text' => 'Funzione motoria normale nei movimenti valutati.'],
        ];
    }

    public static function scoreReading(): ?string
    {
        return 'Più alto è meglio. Minima variazione clinicamente rilevante dell’arto superiore (0-66): circa 4-7 punti nell’ictus cronico con deficit lieve-moderato (Page et al. 2012); circa 12 punti nei pazienti subacuti con deficit moderato-grave.';
    }
}
