<?php

namespace App\Scales;

use App\Models\Scales\PiriformisResult;

/**
 * Clinical scoring system for the diagnosis of the piriformis muscle syndrome (Michel F et al.,
 * Ann Phys Rehabil Med 2013;56:371-83, Table 2), translated into Italian from the English and
 * French texts of the article. Filled in by the physiotherapist (history and clinical tests):
 * 12 criteria, one point each; 8 or more = probable, 6-7 = unlikely, less than 6 = not considered.
 */
class Piriformis extends Scale
{
    public static function key(): string
    {
        return 'pms';
    }

    public static function name(): string
    {
        return 'Score diagnostico della sindrome del piriforme (Michel)';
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
        return 'Probabilità clinica di sindrome del muscolo piriforme (anamnesi e manovre cliniche)';
    }

    public static function population(): string
    {
        return 'Dolore gluteo con o senza sciatalgia, sospetta sindrome del piriforme';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 10 minuti (anamnesi ed esame clinico)';
    }

    public static function description(): ?string
    {
        return 'Score clinico proposto per la diagnosi della sindrome del muscolo piriforme (SMP), una sciatalgia a partenza dal gluteo dovuta alla compressione del nervo sciatico da parte del piriforme. Raccoglie 12 criteri dell’anamnesi e dell’esame clinico: le caratteristiche del dolore gluteo e sciatico, l’assenza di segni di origine lombare e la riproduzione del dolore con le manovre di stiramento, di contrazione contro resistenza e con la palpazione del piriforme.'
            ."\n\n".'Punteggio: un punto per ogni criterio presente, da 0 a 12. SMP probabile con 8 o più punti, poco probabile da 6 a 7, non presa in considerazione sotto 6.'
            ."\n\n".'Nello studio originale (250 pazienti con SMP, 30 con conflitto disco-radicolare e 30 soggetti sani), con la soglia di 8 punti: sensibilità 96,4%, specificità 100%, valore predittivo positivo 100% e negativo 86,9%.'
            ."\n\n".'Originale: Michel F, Decavel P, Toussirot E et al., Piriformis muscle syndrome: diagnostic criteria and treatment of a monocentric series of 250 patients, Ann Phys Rehabil Med 2013;56:371-83 (tabella 2).';
    }

    public static function updatedOn(): string
    {
        return '2026-12-15';
    }

    public static function model(): string
    {
        return PiriformisResult::class;
    }

    public static function therapistOnly(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Segna SI per ogni criterio presente: ogni SI vale 1 punto.'
            ."\n\n".'FAIR: flessione, adduzione e rotazione interna dell’anca. HCLK: tallone sul ginocchio controlaterale (heel contralateral knee).';
    }

    public static function questions(): array
    {
        $buttock = 'Dolore gluteo in corrispondenza della proiezione del muscolo piriforme, riprodotto da:';
        $sciatic = 'Sciatalgia (territorio L5, S1 o tronculare) riprodotta prolungando le manovre cliniche (alcune decine di secondi):';

        return [
            self::yesNo(1, 'Dolore gluteo uni- o bilaterale, fluttuante, con periodi senza dolore nel corso della giornata'),
            self::yesNo(2, 'Assenza di lombalgia'),
            self::yesNo(3, 'Palpazione assiale del rachide non dolorosa (da L2 a S1)'),
            self::yesNo(4, 'Manovra di Lasègue negativa'),
            self::yesNo(5, 'La posizione seduta (spesso prolungata) scatena dolore gluteo e/o sciatalgia'),
            self::yesNo(6, 'Sciatalgia fluttuante, con periodi senza dolore nel corso della giornata'),
            ['section' => $buttock] + self::yesNo(7, 'Manovre di stiramento (FAIR, Freiberg, HCLK)'),
            self::yesNo(8, 'Manovre di contrazione contro resistenza (Beatty)'),
            self::yesNo(9, 'Palpazione'),
            ['section' => $sciatic] + self::yesNo(10, 'Stiramento'),
            self::yesNo(11, 'Contrazione contro resistenza'),
            self::yesNo(12, 'Assenza di irradiazione perineale'),
        ];
    }

    public static function totalNote(): ?string
    {
        return 'Da 0 a 12: un punto per ogni criterio presente; più alto = sindrome del piriforme più probabile.';
    }

    /** Michel et al. 2013, Table 2. */
    public static function interpretations(): array
    {
        return [
            ['min' => 0, 'max' => 5, 'label' => 'Meno di 6: non presa in considerazione',
                'text' => 'La diagnosi di sindrome del piriforme non viene presa in considerazione: cercare un’altra causa del dolore.'],
            ['min' => 6, 'max' => 7, 'label' => 'Da 6 a 7: poco probabile',
                'text' => 'Sindrome del piriforme poco probabile.'],
            ['min' => 8, 'max' => 12, 'label' => '8 o più: probabile',
                'text' => 'Sindrome del piriforme probabile (nello studio originale: sensibilità 96,4%, specificità 100%).'],
        ];
    }

    public static function scoreReading(): ?string
    {
        return 'Più alto = sindrome del piriforme più probabile. È uno score diagnostico, non di gravità: non è pensato per seguire l’andamento nel tempo e non ha una minima variazione clinicamente rilevante. Nello studio originale gli esami strumentali (EMG con H-riflesso in posizione FAIR) servivano a confermare la diagnosi.';
    }

    public static function therapistNote(): ?string
    {
        return 'Traduzione italiana non ufficiale della tabella 2 dell’articolo originale (testi inglese e francese). Lo score è stato proposto e validato da un solo centro: usalo come supporto al ragionamento clinico, non come unico criterio diagnostico.';
    }
}
