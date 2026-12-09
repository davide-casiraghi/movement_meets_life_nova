<?php

namespace App\Scales;

use App\Models\Scales\StartBackResult;

/**
 * Keele STarT Back Screening Tool, Italian version (Maggiani A, Abenavoli A, Ann Ig 2019, Figure 1B;
 * original: Hill JC et al., Arthritis Care Res 2008). 9 questions: 1-8 "In disaccordo" 0 /
 * "In accordo" 1, 9 from 0 to 1 ("Molto" and "Estremamente" 1). Total 0-9 and psychosocial
 * subscore (5-9) 0-5: total <= 3 low risk; subscore <= 3 medium risk; subscore >= 4 high risk.
 */
class StartBack extends Scale
{
    private const AGREE = ['In disaccordo', 'In accordo'];

    public static function key(): string
    {
        return 'sbst';
    }

    public static function name(): string
    {
        return 'STarT Back Screening Tool (SBST)';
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
        return 'Rischio di esito sfavorevole (cronicizzazione) nel mal di schiena';
    }

    public static function population(): string
    {
        return 'Lombalgia, soprattutto nella prima presa in carico';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 2 minuti';
    }

    public static function description(): ?string
    {
        return 'Questionario breve (9 domande) per suddividere i pazienti con mal di schiena in tre gruppi di rischio di esito sfavorevole: basso, medio e alto. Le domande 1-4 riguardano aspetti fisici (dolore irradiato, dolore a spalla o collo, cammino, vestirsi), le domande 5-9 i fattori psicosociali (paura del movimento, ansia, catastrofizzazione, umore, fastidio).'
            ."\n\n".'Punteggio totale da 0 a 9 e punteggio psicosociale (domande 5-9) da 0 a 5. Rischio basso: totale ≤ 3. Rischio medio: totale ≥ 4 e psicosociale ≤ 3. Rischio alto: psicosociale ≥ 4. Serve a scegliere il trattamento iniziale più adatto (stratified care).'
            ."\n\n".'Versione italiana: Maggiani e Abenavoli, Ann Ig 2019 (traduzione e adattamento culturale, non ancora validata). Originale: Hill et al., Arthritis Care Res 2008 (Keele University). Uso non commerciale libero.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return StartBackResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Pensando alle ultime due settimane le chiediamo di selezionare la sua risposta ai seguenti quesiti.';
    }

    public static function questions(): array
    {
        $statements = [
            'Qualche volta il mio mal di schiena si è irradiato alla/e gamba/gambe nelle ultime due settimane.',
            'Qualche volta ho avuto dolore alla/e spalla/e o al collo nelle ultime due settimane.',
            'A causa del mio mal di schiena sono riuscito a camminare solo per brevi distanze.',
            'A causa del mio mal di schiena mi sono vestito più lentamente nelle ultime due settimane.',
            'Rimanere fisicamente attivo per una persona nelle mie condizioni potrebbe aggravare i sintomi.',
            'Mi capita spesso di avere pensieri preoccupanti.',
            'Credo che il mio mal di schiena sia terribile e non migliorerà mai.',
            'Pensando al mio stato d’animo in generale, non mi piace più fare quello che mi dava piacere fare.',
        ];
        $questions = array_map(fn (string $text, int $index) => self::coded($index + 1, $text, self::AGREE, [0, 1]), $statements, array_keys($statements));
        $questions[] = self::coded(9, 'Nel complesso quanto fastidioso è stato il suo mal di schiena nelle ultime due settimane?',
            ['Per nulla', 'Leggermente', 'Moderatamente', 'Molto', 'Estremamente'], [0, 0, 0, 1, 1]);

        return $questions;
    }

    public static function domains(): array
    {
        return [
            'psychosocial' => ['label' => 'Punteggio parziale psicosociale (5-9)', 'items' => ['q5', 'q6', 'q7', 'q8', 'q9'], 'sum' => true, 'min' => 5],
        ];
    }

    public static function showTotal(): bool
    {
        return true;
    }

    public static function totalNote(): ?string
    {
        return 'Totale (tutte le 9 domande) da 0 a 9; la domanda 9 vale 1 solo per "Molto" o "Estremamente".';
    }

    /** Low and medium on the total, high on the psychosocial subscore (the last rule that holds: see Scale::interpretation()). */
    public static function interpretations(): array
    {
        return [
            ['min' => 0, 'max' => 3, 'label' => 'Rischio BASSO (totale da 0 a 3)',
                'text' => 'Buona prognosi: indicato un approccio di prima linea (informazioni, rassicurazione, incoraggiamento a restare attivo, eventuale analgesia).'],
            ['min' => 4, 'max' => 9, 'label' => 'Rischio MEDIO (totale da 4 a 9 e punteggio psicosociale da 0 a 3)',
                'text' => 'Presenza di indicatori fisici di esito sfavorevole: indicato un trattamento fisioterapico mirato (esercizio, terapia manuale).'],
            ['min' => 4, 'max' => 5, 'on' => 'psychosocial', 'label' => 'Rischio ALTO (punteggio psicosociale da 4 a 5)',
                'text' => 'Fattori psicosociali elevati: indicato un approccio fisioterapico con componente psicologica (cognitivo-comportamentale) o un percorso dedicato.'],
        ];
    }

    public static function therapistNote(): ?string
    {
        return 'Versione italiana tradotta e adattata culturalmente (Maggiani e Abenavoli, Ann Ig 2019) e approvata dagli autori originali, ma non ancora validata dal punto di vista psicometrico.'
            ."\n\n".'Il testo è stato trascritto dalla figura 1B dell’articolo, che è a bassa risoluzione: se hai il modulo italiano originale, confronta le frasi.';
    }

    public static function scoreReading(): ?string
    {
        return 'Il risultato è una classe di rischio (basso, medio, alto) che orienta il trattamento, non una misura da seguire nel tempo: non ha una minima variazione clinicamente rilevante.';
    }
}
