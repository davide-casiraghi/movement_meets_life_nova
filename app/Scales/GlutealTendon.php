<?php

namespace App\Scales;

use App\Models\Scales\GlutealTendonResult;

/**
 * VISA-G (Victorian Institute of Sports Assessment - Gluteal tendinopathy), Italian version
 * (Minetto MA et al., Eur J Phys Rehabil Med 2020;56:764-770, Table 1). 1-7 up to 10 points,
 * 8 (A, B or C) up to 30: total 0-100 (100: no symptoms).
 */
class GlutealTendon extends Scale
{
    private const HIP = 'a causa del dolore all’anca';

    public static function key(): string
    {
        return 'visa_g';
    }

    public static function name(): string
    {
        return 'Valutazione Tendinopatia Glutea (VISA-G)';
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
        return 'GTPS (tendinopatia del medio gluteo)';
    }

    public static function population(): string
    {
        return 'Sindrome dolorosa del grande trocantere (tendinopatia glutea)';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario specifico per la tendinopatia glutea (sindrome dolorosa del grande trocantere): dolore, stare sdraiati sul fianco, scale, rampe, alzarsi dopo essere stati seduti, lavori domestici, esercizio, attività in carico.'
            ."\n\n".'Punteggio da 0 a 100: 100 = nessun sintomo.'
            ."\n\n".'Versione italiana: Minetto et al., Eur J Phys Rehabil Med 2020.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return GlutealTendonResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'In questo questionario, il termine "dolore" si riferisce specificamente al dolore all\'anca.';
    }

    public static function therapistNote(): ?string
    {
        return 'Domanda 3, risposta da 2 punti: nella versione italiana pubblicata (Tabella 1) è ripetuta per errore quella della domanda 2 ("Tra 5 e 15 minuti, poi devo cambiare posizione"). '
            .'È stata sostituita da una traduzione di Claude (l’assistente AI del gestionale) della risposta del questionario originale inglese; il resto è il testo italiano pubblicato.';
    }

    public static function questions(): array
    {
        $usualPain = self::zeroToTen(1, 'Il mio solito dolore all’anca è:', "0 = nessun dolore\n10 = dolore forte");
        // 0 (nessun dolore) is 10 points, 10 (dolore forte) is 0.
        foreach ($usualPain['options'] as $value => $option) {
            $usualPain['options'][$value]['score'] = 10 - (int) $value;
        }
        $minutes = fn (array $scores, string $none) => array_map(null, $scores, [$none, '< 10 minuti', 'Tra 10 e 19 minuti', 'Tra 20 e 29 minuti', '≥ 30 minuti']);
        $home = 'Mi muovo solo in casa, senza svolgere altra attività in carico';

        return [
            $usualPain,
            self::choice(2, 'Posso rimanere sdraiato sulla mia anca dolente:', [
                [10, 'Per più di 1 ora'],
                [7, 'Tra 30 e 60 minuti, poi devo cambiare posizione'],
                [5, 'Tra 15 e 30 minuti, poi devo cambiare posizione'],
                [2, 'Tra 5 e 15 minuti, poi devo cambiare posizione'],
                [0, 'Non posso affatto rimanere sdraiato sul lato dolente'],
            ]),
            self::choice(3, 'Camminare in salita o in discesa su una rampa di scale:', [
                [10, 'Utilizzo normalmente le scale, senza avvertire dolore all’anca'],
                [7, 'Utilizzo normalmente le scale, ma avverto lieve dolore all’anca'],
                [5, 'Utilizzo normalmente le scale, ma tenendomi alla ringhiera '.self::HIP],
                [2, 'Faccio le scale un gradino alla volta (portando entrambi i piedi su ogni gradino) '.self::HIP],
                [0, 'Non posso affatto utilizzare le scale '.self::HIP],
            ]),
            self::choice(4, 'Camminare in salita o in discesa su una rampa o una pendenza:', [
                [10, 'Cammino normalmente in salita o in discesa, senza avvertire dolore all’anca'],
                [7, 'Cammino normalmente in salita o in discesa, ma avverto un leggero dolore all’anca'],
                [5, 'Ho lievi difficoltà nel camminare in salita o in discesa, '.self::HIP],
                [2, 'Ho importanti difficoltà nel percorrere una rampa o una pendenza, '.self::HIP],
                [0, 'Non posso affatto camminare in salita o in discesa, '.self::HIP],
            ]),
            self::choice(5, 'Dopo aver mantenuto per 30 minuti una posizione seduta, muoversi per alzarsi e poi camminare è:', [
                [10, 'Possibile senza problemi'],
                [7, 'Difficoltoso per alcuni passi'],
                [5, 'Devo rimanere in piedi per qualche momento, prima di iniziare a camminare'],
                [2, 'Devo rimanere in piedi per meno di 20 secondi, prima di iniziare a camminare'],
                [0, 'Devo rimanere in piedi per più di 20 secondi, prima di iniziare a camminare'],
            ]),
            self::choice(6, 'Lavori domestici o giardinaggio (o attività simili):', [
                [10, 'Posso fare lavori domestici e/o giardinaggio per 1 ora o più'],
                [7, 'Posso fare lavori domestici e/o giardinaggio per intervalli di 30-60 minuti, '.self::HIP],
                [5, 'Posso fare lavori domestici e/o giardinaggio molto limitatamente, '.self::HIP],
                [2, 'Posso fare limitatamente lavori domestici ma non giardinaggio, '.self::HIP],
                [0, 'Non posso affatto fare lavori domestici e/o giardinaggio'],
            ]),
            self::choice(7, 'Svolge regolarmente esercizio, attività fisica o sport?', [
                [10, 'Sì, posso fare esercizio come al solito'],
                [7, 'Un po’ meno esercizio del solito'],
                [4, 'Molto meno esercizio del solito'],
                [0, 'No, non posso fare esercizio, non voglio o non ho tempo'],
            ]),
            self::groupedChoice(8, 'Questa domanda ha 3 sezioni. Risponda solo alla sezione A, oppure B oppure C.', [
                'Il suo attuale dolore all’anca interferisce con la sua capacità di svolgere attività in carico (camminare, fare la spesa, correre, chinarsi, eseguire un affondo)?',
            ], [
                'A' => ['Il mio dolore all’anca è così forte da impedirmi di camminare, fare la spesa, correre o svolgere altra attività in carico. Se questo è il caso, per quanto tempo svolge quotidianamente queste attività?', $minutes([0, 2, 5, 7, 10], $home)],
                'B' => ['Il mio dolore all’anca è presente durante l’attività fisica, ma non è così forte da impedirmi di camminare, fare la spesa, correre o svolgere altra attività in carico. Se questo è il caso, per quanto tempo svolge quotidianamente queste attività?', $minutes([0, 5, 10, 15, 20], $home)],
                'C' => ['Non avverte dolore durante l’attività fisica come camminare, fare la spesa, correre o svolgere altra attività in carico. Se questo è il caso, per quanto tempo svolge quotidianamente queste attività?', $minutes([6, 12, 18, 24, 30], $home)],
            ]),
        ];
    }

    public static function scoreReading(): ?string
    {
        return 'Da 0 a 100, più alto è meglio: quasi tutte le persone senza disturbi ottengono il massimo (Fearon et al. 2015; media 96-98 nelle validazioni danese e olandese). Una minima variazione clinicamente rilevante di 29 punti è stata stimata solo dopo la riparazione chirurgica degli abduttori; nel trattamento conservativo non è stabilita.';
    }
}
