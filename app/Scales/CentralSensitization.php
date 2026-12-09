<?php

namespace App\Scales;

use App\Models\Scales\CentralSensitizationResult;

/**
 * Central Sensitization Inventory (CSI), Italian version "Questionario sulla sensibilizzazione
 * centrale" (original: Mayer TG et al., Pain Pract 2012). Part A: 25 statements from Mai (0) to
 * Sempre (4), total 0-100. Part B: 10 diagnoses (no / sì, with the year), not scored.
 */
class CentralSensitization extends Scale
{
    private const FREQUENCY = ['Mai', 'Raramente', 'Ogni tanto', 'Spesso', 'Sempre'];

    private const DIAGNOSES = [
        'Sindrome delle gambe senza riposo (RLS)',
        'Sindrome da stanchezza cronica',
        'Fibromialgia',
        'Disordini temporo-mandibolari (TMJ)',
        'Emicrania o cefalea/mal di testa tensivo',
        'Sindrome del colon irritabile',
        'Sensibilità chimica multipla',
        'Lesioni cervicali (incluso il colpo di frusta)',
        'Attacchi di ansia o di panico',
        'Depressione',
    ];

    public static function key(): string
    {
        return 'csi';
    }

    public static function name(): string
    {
        return 'Central Sensitization Inventory (CSI)';
    }

    public static function category(): string
    {
        return 'Dolore';
    }

    public static function subcategory(): string
    {
        return 'Meccanismo del dolore';
    }

    public static function assesses(): string
    {
        return 'Sensibilizzazione centrale';
    }

    public static function population(): string
    {
        return 'Dolore cronico';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5-10 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario di screening dei sintomi associati alla sensibilizzazione centrale: un’aumentata risposta del sistema nervoso centrale che amplifica il dolore e si accompagna spesso a stanchezza, disturbi del sonno, della concentrazione e dell’umore, ipersensibilità a luce e odori.'
            ."\n\n".'Parte A: 25 affermazioni da Mai (0) a Sempre (4), totale da 0 a 100; più è alto, più numerosi e frequenti sono i sintomi. Parte B: 10 diagnosi già ricevute (con l’anno), che non entrano nel punteggio ma aiutano a inquadrare il paziente.'
            ."\n\n".'Utile nel dolore cronico per riconoscere una componente di sensibilizzazione centrale e orientare il trattamento (es. educazione sul dolore). Non misura direttamente la sensibilizzazione centrale: va interpretato insieme all’esame clinico.'
            ."\n\n".'Originale: Mayer et al., Pain Practice 2012; versione italiana: Chiarotto et al., Musculoskelet Sci Pract 2018.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return CentralSensitizationResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Selezionare la risposta più appropriata per ciascuna affermazione.';
    }

    public static function questions(): array
    {
        $statements = [
            1 => 'Al risveglio mi sento stanco e non rigenerato',
            'Mi sento i muscoli rigidi e indolenziti',
            'Soffro di attacchi d’ansia',
            'Digrigno o serro i denti',
            'Soffro di diarrea e/o stitichezza',
            'Ho bisogno di aiuto per svolgere le mie attività quotidiane',
            'Sono sensibile alla luce intensa',
            'L’attività fisica mi stanca molto facilmente',
            'Ho dolori in tutto il corpo',
            'Soffro di mal di testa',
            'Sento fastidio alla vescica e/o bruciore, quando urino',
            'Non dormo bene',
            'Ho difficoltà a concentrarmi',
            'Ho problemi cutanei, quali secchezza, prurito o eruzioni cutanee',
            'Lo stress peggiora i miei sintomi fisici',
            'Mi sento triste o depressa/o',
            'Ho poca energia',
            'Ho tensione muscolare al collo e alle spalle',
            'Ho dolore alla mandibola/mascella',
            'Certi odori, quali i profumi, mi provocano vertigini e nausea',
            'Ho spesso bisogno di urinare',
            'Quando la notte cerco di addormentarmi, provo fastidio alle gambe e sento il bisogno di muoverle in modo irrequieto',
            'Ho difficoltà a ricordare le cose',
            'Ho subito un trauma da bambina/o',
            'Ho dolore nella regione pelvica',
        ];

        $questions = [];
        foreach ($statements as $number => $text) {
            $questions[] = self::coded($number, $text, self::FREQUENCY, [0, 1, 2, 3, 4], $number === 1 ? 'Parte A' : null);
        }

        // Part B: not scored, not required.
        foreach (self::DIAGNOSES as $index => $diagnosis) {
            $n = $index + 1;
            $questions[] = ['optional' => true, 'section' => $n === 1
                ? 'Parte B. Per ciascuna diagnosi indicare NO o SÌ e l’anno della diagnosi.'
                : null] + self::detail("b{$n}", "{$n}. {$diagnosis}", ['no' => 'NO', 'si' => 'SÌ']);
            $questions[] = self::measure("b{$n}_year", 'Anno della diagnosi', '', 1900, 2100);
        }

        return $questions;
    }

    public static function totalNote(): ?string
    {
        return 'Somma della Parte A (25 affermazioni da 0 a 4): da 0 a 100. La Parte B non entra nel punteggio. '
            .'Soglia di 40 (Neblett et al. 2013) e livelli di gravità di Neblett et al. 2015, dalla validazione dell’originale inglese.';
    }

    public static function interpretations(): array
    {
        return [
            ['min' => 0, 'max' => 29, 'label' => 'Da 0 a 29: subclinico',
                'text' => 'Sintomi di sensibilizzazione centrale assenti o pochi.'],
            ['min' => 30, 'max' => 39, 'label' => 'Da 30 a 39: lieve',
                'text' => 'Sotto la soglia di 40: una componente di sensibilizzazione centrale è poco probabile.'],
            ['min' => 40, 'max' => 49, 'label' => 'Da 40 a 49: moderato',
                'text' => 'Sopra la soglia di 40: possibile componente di sensibilizzazione centrale, da approfondire con l’esame clinico.'],
            ['min' => 50, 'max' => 59, 'label' => 'Da 50 a 59: grave',
                'text' => 'Probabile componente di sensibilizzazione centrale.'],
            ['min' => 60, 'max' => 100, 'label' => 'Da 60 a 100: estremo',
                'text' => 'Sintomi di sensibilizzazione centrale numerosi e frequenti.'],
        ];
    }

    public static function scoreReading(): ?string
    {
        return 'Più alto = più sintomi di sensibilizzazione centrale. La soglia di 40 orienta il ragionamento clinico, ma non fa diagnosi. Una minima variazione clinicamente rilevante (MCID) non è stabilita: confronta il punteggio nel tempo.';
    }
}
