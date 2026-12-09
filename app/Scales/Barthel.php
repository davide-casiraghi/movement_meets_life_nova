<?php

namespace App\Scales;

use App\Models\Scales\BarthelResult;

/**
 * Barthel Index (Mahoney FI, Barthel DW, Md State Med J 1965), from the Italian form given by the
 * studio. Scored by the physiotherapist on what the patient does: 10 activities of daily living,
 * each with its points (0-5, 0-10 or 0-15); total 0-100, higher is more independent.
 */
class Barthel extends Scale
{
    public static function key(): string
    {
        return 'barthel';
    }

    public static function name(): string
    {
        return 'Barthel Index';
    }

    public static function category(): string
    {
        return 'Autonomia (ADL)';
    }

    public static function subcategory(): string
    {
        return 'ADL di base';
    }

    public static function assesses(): string
    {
        return 'Grado di indipendenza nelle attività di base della vita quotidiana (ADL)';
    }

    public static function population(): string
    {
        return 'Pazienti neurologici (ictus), anziani, riabilitazione e lungodegenza';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'L’indice o scala di Barthel, codificato alla fine degli anni cinquanta dall’infermiera inglese Barthel, ha lo scopo di stabilire il grado di indipendenza del paziente. È composto da 10 item che prevedono le comuni attività quotidiane (ADL, Activities of Daily Living). Ad ogni item è attribuito un punteggio (massimo 100): la somma indica il grado di autonomia del paziente nello svolgimento delle attività di vita quotidiana.'
            ."\n\n".'Fonte: Mahoney FI, Barthel DW, Md State Med J 1965;14:61-65.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return BarthelResult::class;
    }

    public static function therapistOnly(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return '- L’indice di Barthel registra che cosa fa il paziente e non cosa potrebbe fare.'
            ."\n".'- La necessità di supervisione considera il paziente come non indipendente.'
            ."\n".'- L’autonomia del paziente deve essere stabilita in modo oggettivo.'
            ."\n".'- Il valore medio (es. 5) implica che il paziente fornisca più del 50% dello sforzo.'
            ."\n".'- È concesso l’utilizzo di aiuti per essere indipendente.';
    }

    public static function questions(): array
    {
        return [
            self::choice(1, 'Alimentazione', [
                [0, 'Dipendente'],
                [5, 'Necessita di assistenza (es: tagliare il cibo)'],
                [10, 'Indipendente'],
            ]),
            self::choice(2, 'Vestirsi / Svestirsi', [
                [0, 'Dipendente'],
                [5, 'Necessita aiuto ma compie almeno metà del compito in tempo ragionevole'],
                [10, 'Indipendente, si lega le scarpe, usa le cerniere lampo, bottoni'],
            ]),
            self::choice(3, 'Igiene personale', [
                [0, 'Dipendente'],
                [5, 'Si lava la faccia e i denti, si pettina, si rade (inserisce la spina del rasoio)'],
            ]),
            self::choice(4, 'Fare il bagno / doccia', [
                [0, 'Dipendente'],
                [5, 'Indipendente'],
            ]),
            self::choice(5, 'Controllo sfinterico intestinale', [
                [0, 'Incontinente'],
                [5, 'Occasionali incidenti o necessità di aiuto'],
                [10, 'Continente'],
            ]),
            self::choice(6, 'Controllo sfinterico vescicale', [
                [0, 'Incontinente'],
                [5, 'Occasionali incidenti o necessità di aiuto'],
                [10, 'Continente'],
            ]),
            self::choice(7, 'Spostamenti: trasferimento sedia-letto', [
                [0, 'Dipendente, non ha equilibrio da seduto'],
                [5, 'In grado di sedersi, ma necessita della max assistenza per trasferirsi'],
                [10, 'Minima assistenza e supervisione'],
                [15, 'Indipendente'],
            ]),
            self::choice(8, 'Utilizzo della toilette', [
                [0, 'Dipendente'],
                [5, 'Necessita qualche aiuto per l’equilibrio, vestirsi/svestirsi o usare carta igienica'],
                [10, 'Indipendente con l’uso del bagno o della padella'],
            ]),
            self::choice(9, 'Mobilità: deambulazione su terreno piano', [
                [0, 'Immobile'],
                [5, 'Indipendente con la carrozzina per > 45 m'],
                [10, 'Necessita aiuto per > 45 m'],
                [15, 'Indipendente per > 45 m (può usare ausili, es. bastone, ma non girello)'],
            ]),
            self::choice(10, 'Salire o scendere le scale', [
                [0, 'Dipendente'],
                [5, 'Necessita di aiuto o supervisione'],
                [10, 'Indipendente, può usare ausili'],
            ]),
        ];
    }

    public static function totalNote(): ?string
    {
        return 'Da 0 a 100: la somma indica il grado di autonomia del paziente nelle attività di vita quotidiana; più alto = più indipendente.';
    }

    /** Shah, Vanclay e Cooper (J Clin Epidemiol 1989): the bands of dependence of the Barthel Index (0-100). */
    public static function interpretations(): array
    {
        return [
            ['min' => 0, 'max' => 20, 'label' => 'Da 0 a 20: dipendenza totale',
                'text' => 'Il paziente ha bisogno di aiuto in tutte o quasi tutte le attività della vita quotidiana (Shah et al. 1989).'],
            ['min' => 21, 'max' => 60, 'label' => 'Da 21 a 60: dipendenza grave',
                'text' => 'Il paziente ha bisogno di aiuto nella maggior parte delle attività della vita quotidiana.'],
            ['min' => 61, 'max' => 90, 'label' => 'Da 61 a 90: dipendenza moderata',
                'text' => 'Il paziente svolge da solo molte attività, ma ha bisogno di aiuto in alcune.'],
            ['min' => 91, 'max' => 99, 'label' => 'Da 91 a 99: dipendenza lieve',
                'text' => 'Il paziente è quasi del tutto autonomo; ha bisogno di poco aiuto o di supervisione.'],
            ['min' => 100, 'max' => 100, 'label' => '100: indipendenza',
                'text' => 'Il paziente è autonomo in tutte le attività valutate (non significa che possa vivere da solo: la scala non valuta, per esempio, cucinare o le faccende domestiche).'],
        ];
    }

    public static function scoreReading(): ?string
    {
        return 'Più alto è meglio. Minima variazione clinicamente rilevante dopo un ictus: 1,85 punti sulla versione da 0 a 20 (Hsieh et al. 2007), cioè circa 9 punti su 100.';
    }
}
