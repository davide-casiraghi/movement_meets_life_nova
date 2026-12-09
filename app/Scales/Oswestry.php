<?php

namespace App\Scales;

use App\Models\Scales\OswestryResult;

/**
 * Oswestry Disability Index 2.1a, Italian version ODI-I (Monticone M et al., Spine 2009;34(19):2090-2095).
 * Ten sections of six statements, scored 0 (the first) to 5 (the last). The result is
 * the percentage of the points of the sections answered: points / (5 x sections) x 100;
 * section 8 ("se pertinente") may stay empty.
 */
class Oswestry extends Scale
{
    public static function key(): string
    {
        return 'oswestry';
    }

    public static function name(): string
    {
        return 'Oswestry Disability Index (ODI)';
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
        return 'Lombalgia con disabilità medio-alta';
    }

    public static function completionTime(): ?string
    {
        return 'Circa 5 minuti';
    }

    public static function description(): ?string
    {
        return 'Indice di disabilità per la lombalgia: valuta quanto il mal di schiena limita la vita quotidiana in 10 aree (intensità del dolore, cura personale, sollevare pesi, camminare, stare seduti, stare in piedi, dormire, vita sessuale, vita sociale, viaggiare).'
            ."\n\n".'Punteggio in percentuale (0-100%): più è alto, maggiore è la disabilità. Rispetto alla Roland and Morris è più adatto alla disabilità moderata o grave.'
            ."\n\n".'Versione italiana ODI-I: Monticone et al., Spine 2009.';
    }

    public static function updatedOn(): string
    {
        return '2026-12-09';
    }

    public static function model(): string
    {
        return OswestryResult::class;
    }

    public static function patientFillableByDefault(): bool
    {
        return true;
    }

    public static function percentOfAnswered(): bool
    {
        return true;
    }

    public static function instructions(): ?string
    {
        return 'Questo questionario è stato elaborato per darci delle informazioni su quanto i suoi problemi alla schiena (o alla gamba) influenzino la sua capacità di cavarsela nella vita di tutti i giorni. '
            .'La preghiamo di rispondere a tutte le domande del questionario. Faccia una crocetta su una sola casella per ciascuna domanda, scegliendo quella che più si avvicina a come si sente oggi.';
    }

    public static function questions(): array
    {
        return [
            self::statements(1, 'Intensità del dolore', [
                'Al momento non ho dolore.',
                'Al momento il dolore è molto lieve.',
                'Al momento il dolore è di media intensità.',
                'Al momento il dolore è abbastanza forte.',
                'Al momento il dolore è molto forte.',
                'Al momento il dolore è il massimo immaginabile.',
            ]),
            self::statements(2, 'Cura personale (lavarsi, vestirsi, ecc.)', [
                'Riesco a prendermi cura di me stesso/a normalmente senza sentire più dolore del solito.',
                'Riesco a prendermi cura di me stesso/a normalmente ma mi fa molto male.',
                'Mi fa male prendermi cura di me stesso/a e sono lento/a e prudente.',
                "Ho bisogno di un po' di aiuto ma riesco per lo più a prendermi cura di me stesso/a.",
                'Ho bisogno di aiuto ogni giorno in quasi tutti gli aspetti della cura di me stesso/a.',
                'Non mi vesto, mi lavo con difficoltà e sto a letto.',
            ]),
            self::statements(3, 'Alzare pesi', [
                'Riesco a sollevare oggetti pesanti senza sentire più dolore del solito.',
                'Riesco a sollevare oggetti pesanti ma sentendo più dolore del solito.',
                'Il dolore mi impedisce di sollevare oggetti pesanti da terra, ma ci riesco se sono posizionati in maniera opportuna, per esempio su un tavolo.',
                'Il dolore mi impedisce di sollevare oggetti pesanti, ma riesco a sollevare oggetti leggeri o di medio peso se sono posizionati in maniera opportuna.',
                'Riesco a sollevare solo oggetti molto leggeri.',
                'Non riesco a sollevare o trasportare assolutamente niente.',
            ]),
            self::statements(4, 'Camminare', [
                'Il dolore non mi impedisce di percorrere qualsiasi distanza a piedi.',
                'Il dolore mi impedisce di camminare per più di un chilometro.',
                'Il dolore mi impedisce di camminare per più di 500 metri.',
                'Il dolore mi impedisce di camminare per più di 100 metri.',
                'Riesco a camminare solo con un bastone o delle stampelle.',
                'Sto per lo più a letto e mi trascino per arrivare in bagno.',
            ]),
            self::statements(5, 'Stare seduto/a', [
                'Riesco a stare seduto/a su qualsiasi sedia per tutto il tempo che mi va.',
                'Riesco a stare seduto/a sulla mia sedia preferita per tutto il tempo che mi va.',
                'Il dolore mi impedisce di stare seduto/a per più di 1 ora.',
                'Il dolore mi impedisce di stare seduto/a per più di mezzora.',
                'Il dolore mi impedisce di stare seduto/a per più di 10 minuti.',
                'Il dolore mi impedisce del tutto di stare seduto/a.',
            ]),
            self::statements(6, 'Stare in piedi', [
                'Riesco a stare in piedi per tutto il tempo che mi va senza sentire più dolore del solito.',
                'Riesco a stare in piedi per tutto il tempo che mi va, ma sentendo più dolore del solito.',
                'Il dolore mi impedisce di stare in piedi per più di 1 ora.',
                'Il dolore mi impedisce di stare in piedi per più di mezzora.',
                'Il dolore mi impedisce di stare in piedi per più di 10 minuti.',
                'Il dolore mi impedisce del tutto di stare in piedi.',
            ]),
            self::statements(7, 'Dormire', [
                'Il mio sonno non viene mai disturbato dal dolore.',
                'Il mio sonno viene disturbato ogni tanto dal dolore.',
                'A causa del dolore dormo meno di 6 ore.',
                'A causa del dolore dormo meno di 4 ore.',
                'A causa del dolore dormo meno di 2 ore.',
                'Il dolore mi impedisce del tutto di dormire.',
            ]),
            // "Se pertinente": it can stay unanswered (the percentage counts the sections answered).
            self::statements(8, 'Vita sessuale (se pertinente)', [
                'La mia vita sessuale è normale e non mi provoca più dolore del solito.',
                'La mia vita sessuale è normale, ma mi provoca più dolore del solito.',
                'La mia vita sessuale è quasi normale, ma mi provoca molto dolore.',
                'La mia vita sessuale è fortemente limitata dal dolore.',
                'La mia vita sessuale è quasi inesistente a causa del dolore.',
                'Il dolore mi impedisce del tutto di avere una vita sessuale.',
            ], optional: true),
            self::statements(9, 'Vita sociale', [
                'La mia vita sociale è normale e non mi provoca più dolore del solito.',
                'La mia vita sociale è normale, ma aumenta il livello di dolore.',
                'Il dolore non ha effetti significativi sulla mia vita sociale, a parte il fatto di limitare alcuni dei miei interessi che richiedono più energia (ad esempio sport, ecc.).',
                'Il dolore limita la mia vita sociale e non esco così spesso come al solito.',
                'Il dolore limita la mia vita sociale alla mia abitazione.',
                'Non ho vita sociale a causa del dolore.',
            ]),
            self::statements(10, 'Viaggiare', [
                'Riesco a viaggiare in ogni luogo senza dolore.',
                'Riesco a viaggiare in ogni luogo, ma sentendo più dolore del solito.',
                'Mi fa male, ma riesco a viaggiare per più di due ore.',
                "Il dolore mi limita a viaggi che durano meno di un'ora.",
                'Il dolore mi limita a viaggi brevi e necessari che durano meno di 30 minuti.',
                'Il dolore mi impedisce di viaggiare, tranne che per fare le mie cure.',
            ]),
        ];
    }

    public static function interpretations(): array
    {
        return [
            ['min' => 0, 'max' => 20, 'label' => 'Da 0% a 20%: disabilità minima',
                'text' => 'Il paziente riesce a svolgere la maggior parte delle attività quotidiane. Di solito non è indicato alcun trattamento, a parte consigli su come sollevare pesi, stare seduti e fare esercizio.'],
            ['min' => 21, 'max' => 40, 'label' => 'Da 21% a 40%: disabilità moderata',
                'text' => 'Il paziente prova più dolore e difficoltà nello stare seduto, nel sollevare pesi e nello stare in piedi. Viaggiare e la vita sociale sono più difficili e potrebbe non riuscire a lavorare. Cura personale, attività sessuale e sonno non sono molto compromessi e di solito il paziente può essere trattato in modo conservativo.'],
            ['min' => 41, 'max' => 60, 'label' => 'Da 41% a 60%: disabilità grave',
                'text' => 'Il dolore resta il problema principale, ma anche le attività della vita quotidiana ne risentono. Questi pazienti richiedono un\'indagine approfondita.'],
            ['min' => 61, 'max' => 80, 'label' => 'Da 61% a 80%: disabilità invalidante',
                'text' => 'Il mal di schiena incide su tutti gli aspetti della vita del paziente. È necessario un intervento attivo.'],
            ['min' => 81, 'max' => 100, 'label' => 'Da 81% a 100%',
                'text' => 'Questi pazienti sono costretti a letto oppure stanno esagerando i sintomi.'],
        ];
    }

    public static function scoreReading(): ?string
    {
        return 'Più basso è meglio. Variazione clinicamente rilevante: 10 punti, o un miglioramento del 30% rispetto all’inizio (Ostelo et al. 2008).';
    }
}
