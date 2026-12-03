<?php

namespace App\Scales;

use App\Models\Scales\RolandMorrisResult;

/** Roland and Morris Disability Questionnaire: 24 SI/NO, every SI counts 1 point. */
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

    public static function updatedOn(): string
    {
        return '2026-12-03';
    }

    public static function model(): string
    {
        return RolandMorrisResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function questions(): array
    {
        return [
            self::yesNo(1, 'Sto a casa la maggior parte del tempo a causa della mia schiena.'),
            self::yesNo(2, 'Cambio continuamente posizione nel tentativo di trovarne una confortevole per la schiena.'),
            self::yesNo(3, 'Cammino più lentamente del solito a causa della mia schiena.'),
            self::yesNo(4, 'A causa della mia schiena non faccio più nessuno dei lavori che normalmente facevo in casa.'),
            self::yesNo(5, 'A causa della mia schiena devo usare il corrimano per salire le scale.'),
            self::yesNo(6, 'A causa della mia schiena devo sdraiarmi più spesso per riposare.'),
            self::yesNo(7, 'A causa della mia schiena devo afferrarmi a qualcosa per alzarmi dalla poltrona.'),
            self::yesNo(8, 'A causa della mia schiena cerco di farmi aiutare dagli altri per determinate azioni.'),
            self::yesNo(9, 'Mi vesto più lentamente del solito a causa della mia schiena.'),
            self::yesNo(10, 'Posso stare in piedi soltanto per brevi periodi a causa della mia schiena.'),
            self::yesNo(11, 'A causa della mia schiena evito di piegarmi o di inginocchiarmi.'),
            self::yesNo(12, 'Trovo difficoltà ad alzarmi dalla sedia a causa della mia schiena.'),
            self::yesNo(13, 'La schiena mi fa male quasi sempre.'),
            self::yesNo(14, 'Trovo difficoltà a girarmi nel letto a causa della mia schiena.'),
            self::yesNo(15, 'Non ho un buon appetito a causa del mio mal di schiena.'),
            self::yesNo(16, 'Ho problemi a mettermi le calze a causa del mio mal di schiena.'),
            self::yesNo(17, 'Cammino solo per brevi tratti a causa del mio mal di schiena.'),
            self::yesNo(18, 'Dormo meno bene a causa della mia schiena.'),
            self::yesNo(19, 'A causa del mio mal di schiena ho bisogno dell’aiuto di qualcuno per vestirmi.'),
            self::yesNo(20, 'Sto seduto quasi tutto il giorno a causa della mia schiena.'),
            self::yesNo(21, 'Evito i lavori pesanti in casa a causa della mia schiena.'),
            self::yesNo(22, 'A causa del mio mal di schiena sono più irritabile e intollerante del solito con le persone.'),
            self::yesNo(23, 'A causa della mia schiena salgo più lentamente le scale.'),
            self::yesNo(24, 'Sto nel letto la maggior parte del tempo a causa della mia schiena.'),
        ];
    }

    public static function interpretations(): array
    {
        return [
            ['min' => 0, 'max' => 9, 'label' => 'Da 0 a 9 risposte SI', 'text' => 'Lombalgia sub-acuta o cronica a bassa disabilità: gestione da parte del Medico di Medicina Generale.'],
            ['min' => 10, 'max' => 13, 'label' => 'Da 10 a 13 risposte SI', 'text' => 'Lombalgia sub-acuta o cronica a media disabilità.'],
            ['min' => 14, 'max' => 24, 'label' => 'Almeno 14 risposte SI', 'text' => 'Lombalgia sub-acuta o cronica ad alta disabilità: gestione da parte di un team specialistico esperto.'],
        ];
    }
}
