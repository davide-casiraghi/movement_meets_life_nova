<?php

namespace App\Scales;

use App\Models\Scales\LefsResult;

/**
 * Lower Extremity Functional Scale (Binkley JM et al., Phys Ther 1999), from the Italian
 * translation of the form given by the studio: NOT the validated Italian version (Cacchio A et
 * al., J Clin Epidemiol 2010). 20 activities, each 0-4 (4: no difficulty); total 0-80, higher
 * is better. With the affected limb (not scored).
 */
class Lefs extends Scale
{
    private const ACTIVITIES = [
        'Svolgere le sue abituali attività di lavoro, domestiche o di studio.',
        'Praticare i suoi abituali hobby e le sue attività ricreative o sportive.',
        'Entrare o uscire dalla vasca da bagno.',
        'Camminare da una stanza all’altra.',
        'Mettersi le scarpe o le calze.',
        'Accovacciarsi.',
        'Sollevare un oggetto da terra, per esempio una borsa della spesa.',
        'Svolgere lavori domestici leggeri.',
        'Svolgere lavori domestici pesanti.',
        'Salire o scendere dall’auto.',
        'Camminare per 2 isolati (circa 300 metri).',
        'Camminare per circa 1,5 km.',
        'Salire o scendere 10 gradini (circa una rampa di scale).',
        'Stare in piedi per 1 ora.',
        'Stare seduto per 1 ora.',
        'Correre su un terreno piano.',
        'Correre su un terreno irregolare.',
        'Fare bruschi cambi di direzione mentre corre veloce.',
        'Saltellare su un piede.',
        'Girarsi nel letto.',
    ];

    private const ANSWERS = [
        [0, 'Difficoltà estrema o impossibile'],
        [1, 'Molta difficoltà'],
        [2, 'Moderata difficoltà'],
        [3, 'Poca difficoltà'],
        [4, 'Nessuna difficoltà'],
    ];

    public static function key(): string
    {
        return 'lefs';
    }

    public static function name(): string
    {
        return 'Lower Extremity Functional Scale (LEFS)';
    }

    public static function category(): string
    {
        return 'Arto inferiore';
    }

    public static function subcategory(): string
    {
        return 'Generale';
    }

    public static function assesses(): string
    {
        return 'Funzione dell’arto inferiore nelle attività quotidiane, lavorative, ricreative e sportive';
    }

    public static function population(): string
    {
        return 'Disturbi muscoloscheletrici dell’arto inferiore (anca, ginocchio, caviglia e piede)';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario di 20 attività (lavoro e casa, hobby e sport, vasca da bagno, camminare, scarpe e calze, accovacciarsi, sollevare pesi, scale, stare in piedi e seduti, correre, cambi di direzione, saltellare, girarsi nel letto): per ognuna il paziente indica quanta difficoltà ha oggi a causa del problema all’arto inferiore. Vale per qualsiasi distretto dell’arto inferiore, quindi è utile anche per confrontare pazienti con problemi diversi.'
            ."\n\n".'Ogni attività vale da 0 (difficoltà estrema o impossibile) a 4 (nessuna difficoltà): il totale va da 0 a 80, più alto = funzione migliore. Si può esprimere anche in percentuale. La variazione minima clinicamente importante (MCID) è di circa 9 punti, il cambiamento minimo rilevabile (MDC) di circa 6.'
            ."\n\n".'Originale: Binkley et al., Phys Ther 1999. Versione italiana validata: Cacchio et al., J Clin Epidemiol 2010.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return LefsResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Gentile Signore/Signora, siamo interessati a sapere se Lei, a causa del suo problema, sta avendo qualche difficoltà nello svolgere le varie attività di seguito elencate.'
            ."\n".'Le chiediamo cortesemente di indicare una risposta per ogni attività.'
            ."\n\n".'Oggi, Lei ha o potrebbe avere qualche difficoltà in attività come:';
    }

    public static function questions(): array
    {
        $questions = [['optional' => true] + self::detail('side', 'Arto interessato', ['destro' => 'Destro', 'sinistro' => 'Sinistro'])];
        foreach (self::ACTIVITIES as $index => $activity) {
            $questions[] = self::choice($index + 1, $activity, self::ANSWERS);
        }

        return $questions;
    }

    public static function totalNote(): ?string
    {
        return 'Da 0 a 80: più alto = funzione migliore. In percentuale: (punteggio ÷ 80) × 100. '
            .'Se il paziente lascia un’attività senza risposta, chiedigli di completarla.';
    }

    public static function therapistNote(): ?string
    {
        return 'Traduzione italiana NON ufficiale della Lower Extremity Functional Scale (Binkley et al., 1999), presa dal modulo dello studio: non è la versione validata. '
            .'Per ricerca e documentazione formale è da preferire la versione italiana validata (Cacchio A, De Blasis E, Necozione S, et al. J Clin Epidemiol 2010;63(5):550-557).';
    }

    public static function scoreReading(): ?string
    {
        return 'Da 0 a 80, più alto è meglio. Minima variazione clinicamente rilevante (MCID): 9 punti (Binkley et al. 1999); minima variazione rilevabile: 9 punti nello studio originale, 6 in una revisione successiva (Mehta et al.).';
    }
}
