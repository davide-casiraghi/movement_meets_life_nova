<?php

namespace App\Scales;

use App\Models\Scales\RolandMorrisResult;

/**
 * Roland and Morris Disability Questionnaire, Italian version (Padua R et al., Eur Spine J 2002;11:126-9):
 * 24 SI/NO, every SI counts 1 point.
 */
class RolandMorris extends Scale
{
    public static function key(): string
    {
        return 'roland_morris';
    }

    public static function name(): string
    {
        return 'Roland and Morris Disability Questionnaire';
    }

    public static function category(): string
    {
        return 'Rachide';
    }

    public static function subcategory(): string
    {
        return 'Lombare';
    }

    public static function assesses(): string
    {
        return 'Disabilità';
    }

    public static function population(): string
    {
        return 'Lombalgia comune, cioè con disabilità lieve-moderata';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario sulla disabilità dovuta al mal di schiena (lombalgia). Il paziente segna, tra 24 affermazioni sulle attività quotidiane, quelle che lo descrivono oggi.'
            ."\n\n".'Punteggio: un punto per ogni affermazione segnata, da 0 (nessuna disabilità) a 24 (disabilità massima). È rapido da compilare ed è adatto a seguire nel tempo la lombalgia, soprattutto con disabilità lieve o moderata.'
            ."\n\n".'Versione italiana: Padua et al., Eur Spine J 2002.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return RolandMorrisResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        // A blank line: a new paragraph.
        return "Quando la schiena fa male, hai difficoltà a fare le normali attività quotidiane.\n\n"
            ."Questa lista contiene alcune affermazioni che altri pazienti hanno usato per descrivere la propria condizione quando hanno dolori alla schiena.\n\n"
            .'Quando leggi la lista pensa a te stesso OGGI. '
            ."Se leggi un'affermazione che descrive te stesso oggi, segnalala. Se l'affermazione non descrive la tua condizione di oggi lascia lo spazio in bianco e vai alla successiva. "
            .'Ricorda: segna solamente le affermazioni che sei sicuro descrivano te stesso oggi.';
    }

    public static function questions(): array
    {
        return [
            ['section' => 'A causa della schiena'] + self::yesNo(1, "Resto a casa per la maggior parte del tempo"),
            self::yesNo(2, "Cambio posizione di frequente per cercare di stare senza fastidio"),
            self::yesNo(3, "Cammino più lentamente del solito"),
            self::yesNo(4, "Non faccio i lavori che di solito faccio a casa"),
            self::yesNo(5, "Uso il corrimano per salire le scale"),
            self::yesNo(6, "Resto coricato per riposare più spesso"),
            self::yesNo(7, "Devo appoggiarmi per alzarmi dalla sedia"),
            self::yesNo(8, "Cerco di fare in modo che gli altri facciano le cose per me"),
            self::yesNo(9, "Mi vesto più lentamente"),
            self::yesNo(10, "Riesco a stare in piedi solo per brevi periodi"),
            self::yesNo(11, "Cerco di non chinarmi e di non inginocchiarmi"),
            self::yesNo(12, "Ho difficoltà ad alzarmi da una sedia"),
            self::yesNo(13, "Ho male per la maggior parte del tempo"),
            self::yesNo(14, "Ho difficoltà nel girarmi nel letto"),
            self::yesNo(15, "Il mio appetito non è buono"),
            self::yesNo(16, "Ho problemi a mettermi calze o i calzini"),
            self::yesNo(17, "Cammino solo per brevi distanze"),
            self::yesNo(18, "Dormo meno bene"),
            self::yesNo(19, "Mi vesto con l'aiuto di qualcun altro"),
            self::yesNo(20, "Resto seduto per la maggior parte del tempo"),
            self::yesNo(21, "Evito lavori pesanti in casa"),
            self::yesNo(22, "Sono più irritabile del solito con gli altri"),
            self::yesNo(23, "Salgo le scale più lentamente del solito"),
            self::yesNo(24, "Sto a letto la maggior parte del tempo"),
        ];
    }

    /** The authors gave no levels of disability: no interpretation, how to read the change instead. */
    public static function totalNote(): ?string
    {
        return 'Punteggio da 0 (nessuna disabilità) a 24 (disabilità massima).';
    }

    public static function scoreReading(): ?string
    {
        return 'Più basso è meglio (0 = nessuna disabilità). Variazione clinicamente rilevante: almeno 5 punti, o un miglioramento del 30% rispetto all’inizio (Ostelo et al. 2008); alcuni studi indicano valori più bassi (2-3,5 punti).';
    }
}
