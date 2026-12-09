<?php

namespace App\Scales;

use App\Models\Scales\ScaleResult;

/**
 * A scale of the "Scale di valutazione" (Schede di valutazione), written in code.
 *
 * Every scale has two parts: the questionnaire (filled in by the physiotherapist or by
 * the patient through "Invia questionario") and the part of the physiotherapist (total,
 * interpretation, observations), never shown to the patient. Each scale keeps its
 * results in its own table (see model()).
 *
 * A question: ['key' => 'q1', 'number' => ?int, 'type' => 'yesno'|'scale'|'choice'|'text'|'measure',
 * 'text' => ..., 'hint' => ?string, 'options' => [value => ['label' => ..., 'score' => int|float, 'group' => ?string]],
 * 'optional' => bool, 'intro' => list<string>, 'groups' => [letter => text], 'code' => ?string (shown instead of the number, e.g. KOOS "S1")].
 * The answer saved is the value of the chosen option ("text": what was written).
 * A question with groups (e.g. VISA-A-I 8A/8B/8C) has one answer, in one of its groups.
 * "measure": a number measured by the physiotherapist (a time, a distance...), saved as "12.5";
 * the scales of measures (performance tests, see results()) have no total of points.
 */
abstract class Scale
{
    /** The categories of the scales (column "Categoria" of the Scale di valutazione). */
    public const CATEGORIES = [
        'Dolore',
        'Rachide',
        'Arto superiore',
        'Arto inferiore',
        'Neurologia',
        'Equilibrio e cadute',
        'Mobilità e performance',
        'Autonomia (ADL)',
        'Cardiorespiratorio',
        'Scale generiche e esito globale',
    ];

    /** The subcategories of each category (column "Sottocategoria"). */
    public const SUBCATEGORIES = [
        'Dolore' => ['Intensità', 'Qualità del dolore', 'Meccanismo del dolore', 'Fattori psicosociali'],
        'Rachide' => ['Lombare', 'Cervicale'],
        'Arto superiore' => ['Generale', 'Spalla', 'Gomito', 'Polso e mano'],
        'Arto inferiore' => ['Generale', 'Anca', 'Ginocchio', 'Caviglia e piede'],
        'Neurologia' => ['Ictus', 'Tono e spasticità', 'Parkinson', 'Sclerosi multipla', 'Lesione midollare'],
        'Equilibrio e cadute' => ['Equilibrio', 'Paura di cadere'],
        'Mobilità e performance' => ['Cammino', 'Funzione arti inferiori'],
        'Autonomia (ADL)' => ['ADL di base', 'ADL strumentali'],
        'Cardiorespiratorio' => ['Dispnea', 'Fatica e sforzo'],
        'Scale generiche e esito globale' => ['Qualità di vita', 'Obiettivi del paziente', 'Cambiamento percepito'],
    ];

    /** The longest answer to a "text" question. */
    public const TEXT_MAX = 2000;

    abstract public static function key(): string;

    abstract public static function name(): string;

    /** One of CATEGORIES. */
    abstract public static function category(): string;

    /** One of the SUBCATEGORIES of its category. */
    abstract public static function subcategory(): string;

    /** "Cosa valuta" (column of the Scale di valutazione). */
    abstract public static function assesses(): string;

    /** "Popolazione": the patients the scale is meant for. */
    abstract public static function population(): string;

    /**
     * "Tempo" of the "Descrizione scala" (last, after "Compilazione"): to fill in the questionnaire
     * or carry out the test, an indication as reported in the literature. Null: not shown.
     */
    public static function completionTime(): ?string
    {
        return null;
    }

    /** When the scale was last changed (Y-m-d), shown as "Ultima modifica". */
    abstract public static function updatedOn(): string;

    /** @return class-string<ScaleResult> */
    abstract public static function model(): string;

    /** @return list<array<string, mixed>> see the class */
    abstract public static function questions(): array;

    /** Default of "Compilabile dal paziente". */
    /**
     * A performance test (e.g. 10 Meter Walk Test): measured by the physiotherapist, never sent
     * to the patient; it has results() instead of a total of points.
     */
    public static function isPerformanceTest(): bool
    {
        return static::results() !== [];
    }

    /**
     * Done only by the physiotherapist, never sent to the patient: the performance tests and the
     * scales the physiotherapist scores by observing the patient (e.g. Tinetti).
     */
    public static function therapistOnly(): bool
    {
        return static::isPerformanceTest();
    }

    /**
     * The results of a performance test, computed from its measures: key => ['label', 'unit',
     * 'op' => 'value' (the measure) | 'mean' (of the measures answered) | 'rate' (factor / mean),
     * 'items' => [question keys], 'factor' => float, 'decimals' => int, 'main' => bool].
     * The main result is the one of interpretations().
     *
     * @return array<string, array{label: string, unit: string, op: string, items: list<string>, factor?: float, decimals: int, main?: bool}>
     */
    public static function results(): array
    {
        return [];
    }

    /** Shown under the results (e.g. how they are computed). */
    public static function resultsNote(): ?string
    {
        return null;
    }

    /** @return array<string, array{label: string, unit: string, decimals: int, value: ?float}> */
    public static function resultValues(array $answers): array
    {
        $values = [];
        foreach (static::results() as $key => $result) {
            $measures = array_values(array_filter(array_map(fn (string $item) => is_numeric($answers[$item] ?? null) ? (float) $answers[$item] : null, $result['items']), fn ($value) => $value !== null));
            $mean = $measures === [] ? null : array_sum($measures) / count($measures);
            $value = match ($result['op']) {
                'rate' => $mean ? $result['factor'] / $mean : null,
                default => $mean,
            };
            $values[$key] = ['label' => $result['label'], 'unit' => $result['unit'], 'decimals' => $result['decimals'], 'value' => $value === null ? null : round($value, $result['decimals'])];
        }

        return $values;
    }

    /** 0,85 (with the decimals of the result). */
    public static function formatMeasure(float $value, int $decimals): string
    {
        return number_format($value, $decimals, ',', '.');
    }

    public static function patientFillableByDefault(): bool
    {
        return false;
    }

    /** "Descrizione scala", for the physiotherapist: purpose, structure, score, source; a blank line starts a new paragraph. */
    public static function description(): ?string
    {
        return null;
    }

    /** Shown above the questions (also to the patient); a blank line starts a new paragraph. */
    public static function instructions(): ?string
    {
        return null;
    }

    /**
     * True: the result is a percentage of the points of the questions answered (e.g. Oswestry:
     * points / (5 x sections answered) x 100). False: the sum of the points.
     */
    public static function percentOfAnswered(): bool
    {
        return false;
    }

    /**
     * The scores of the domains (subscales): key => ['label' => ..., 'items' => [question keys],
     * 'sum' => bool, 'min' => int]. A domain is the mean of the points of its questions answered
     * (e.g. SF-36, QuickDASH: 0-100), or their sum with 'sum' => true (e.g. TSK 1 and TSK 2).
     * With fewer than 'min' answers (default 1) it has no score. 'max': the highest score shown
     * (default 100 for a mean, the highest sum for a sum; e.g. 5 for a mean of answers from 1 to 5).
     *
     * @return array<string, array{label: string, items: list<string>, sum?: bool, min?: int, max?: int}>
     */
    public static function domains(): array
    {
        return [];
    }

    /** The total is shown with the domains too (by default only without domains). */
    public static function showTotal(): bool
    {
        return static::domains() === [];
    }

    /** A note for the physiotherapist at the end of the part of the physiotherapist (e.g. an unofficial translation); never shown to the patient. */
    public static function therapistNote(): ?string
    {
        return null;
    }

    /** Shown under the total (e.g. how to read it, when the scale has no interpretations). */
    public static function totalNote(): ?string
    {
        return null;
    }

    /** Shown under the scores of the domains (e.g. "più alto è meglio"). */
    public static function domainsNote(): ?string
    {
        return null;
    }

    /** @return array<string, array{label: string, score: int|float|null, max: int|float}> the score of each domain (null: not enough answers) */
    public static function domainScores(array $answers): array
    {
        $points = [];
        $highest = [];
        foreach (static::questions() as $question) {
            if ($question['options']) {
                $highest[$question['key']] = max(array_column($question['options'], 'score'));
            }
            $value = $answers[$question['key']] ?? null;
            if ($value !== null && isset($question['options'][$value])) {
                $points[$question['key']] = $question['options'][$value]['score'];
            }
        }

        $scores = [];
        foreach (static::domains() as $key => $domain) {
            $sum = $domain['sum'] ?? false;
            $answered = array_values(array_intersect_key($points, array_flip($domain['items'])));
            $score = count($answered) >= max(1, $domain['min'] ?? 1)
                ? ($sum ? array_sum($answered) : round(array_sum($answered) / count($answered), 1))
                : null;
            $scores[$key] = [
                'label' => $domain['label'],
                'score' => $score,
                'max' => $domain['max'] ?? ($sum ? array_sum(array_intersect_key($highest, array_flip($domain['items']))) : 100),
            ];
        }

        return $scores;
    }

    /** "INTERPRETAZIONE DEL RISULTATO", in ascending order (in % with percentOfAnswered): @return list<array{min: int, max: int, label: string, text: string}> */
    /** "Interpretazione del risultato", for every scale: how to read the score, the MCID or the values of healthy people (with the sources). */
    public static function scoreReading(): ?string
    {
        return null;
    }

    /** With no bands of severity in the literature: shown in place of the bands. */
    public const NO_BANDS = 'In letteratura non esistono fasce di gravità validate per questa scala: il punteggio si legge confrontandolo nel tempo, tra una valutazione e l’altra.';

    public static function interpretations(): array
    {
        return [];
    }

    /** @return list<string> the keys of the questions (also the columns of the table) */
    public static function questionKeys(): array
    {
        return array_column(static::questions(), 'key');
    }

    /** @return list<string> the questions to answer (the patient must answer them all) */
    public static function requiredKeys(): array
    {
        return array_column(array_filter(static::questions(), fn (array $question) => ! $question['optional']), 'key');
    }

    /** "Domanda 3" or the text of a question without number ("Lato affetto"). */
    public static function questionLabel(string $key): string
    {
        $question = collect(static::questions())->firstWhere('key', $key);

        return $question === null ? $key : ($question['number'] !== null ? 'domanda '.($question['code'] ?? $question['number']) : $question['text']);
    }

    public static function maxScore(): int|float
    {
        return array_sum(array_map(fn (array $question) => $question['options'] ? max(array_column($question['options'], 'score')) : 0, static::questions()));
    }

    /** 51,5 or 52. */
    public static function formatScore(int|float $score): string
    {
        return fmod((float) $score, 1.0) === 0.0 ? (string) (int) $score : number_format((float) $score, 1, ',', '');
    }

    /** The total of the answers given (unanswered questions count 0). */
    public static function score(array $answers): int|float
    {
        $total = 0;
        foreach (static::questions() as $question) {
            $value = $answers[$question['key']] ?? null;
            if ($value !== null && isset($question['options'][$value])) {
                $total += $question['options'][$value]['score'];
            }
        }

        // Scores with decimals (e.g. 8,5 of a KJOC line): no 94,99999 from the sum.
        return is_float($total) ? round($total, 6) : $total;
    }

    /** The highest points of the questions answered (the "punteggio massimo possibile"). */
    public static function answeredMax(array $answers): int|float
    {
        $max = 0;
        foreach (static::questions() as $question) {
            if ($question['options'] && isset($answers[$question['key']]) && isset($question['options'][$answers[$question['key']]])) {
                $max += max(array_column($question['options'], 'score'));
            }
        }

        return $max;
    }

    /** The result: the sum of the points, or their percentage (one decimal) with percentOfAnswered(); the main result of a performance test (null: not measured). */
    public static function total(array $answers): int|float|null
    {
        if (static::isPerformanceTest()) {
            $main = collect(static::results())->search(fn (array $result) => $result['main'] ?? false);

            return $main === false ? null : static::resultValues($answers)[$main]['value'];
        }
        if (! static::percentOfAnswered()) {
            return static::score($answers);
        }
        $possible = static::answeredMax($answers);

        return $possible > 0 ? round(static::score($answers) / $possible * 100, 1) : 0;
    }

    /** The highest result: 100 (%) or the highest sum. */
    public static function totalMax(): int|float
    {
        return static::percentOfAnswered() ? 100 : static::maxScore();
    }

    /**
     * The range of the result: the first whose max is not below it (e.g. 20,5% is in 21-40%).
     * When a range has 'on' (the key of a domain), the ranges are rules instead: each holds when
     * its value (the score of the domain 'on', or the total) is from min to max, and the last one
     * that holds is the result (e.g. STarT Back: low and medium on the total, high on the
     * psychosocial subscore); $answers gives the scores of the domains.
     *
     * @return array{min: int, max: int, label: string, text: string, on?: string}|null
     */
    /**
     * The interpretations that hold (their indexes), the ones to highlight. With 'on' (a domain):
     * the last rule that holds of each 'group' (rules without a group are one group, e.g. STarT Back:
     * "alto" wins over "medio"; CAIT: one for the left ankle and one for the right). Without 'on':
     * the one of the total, as interpretation().
     *
     * @return array<int, int>
     */
    public static function holdingInterpretations(int|float|null $total, array $answers = []): array
    {
        $ranges = static::interpretations();
        if (! static::groupedInterpretations()) {
            $current = static::interpretation($total, $answers);

            return $current === null ? [] : [array_search($current, $ranges, true)];
        }

        $domains = static::domainScores($answers);
        $last = [];
        foreach ($ranges as $index => $range) {
            $value = isset($range['on']) ? ($domains[$range['on']]['score'] ?? null) : $total;
            if ($value !== null && $value >= $range['min'] && $value <= $range['max']) {
                $last[$range['group'] ?? ''] = $index;
            }
        }

        return array_values($last);
    }

    /** With 'on' (a domain) or 'group': more interpretations can hold at the same time, one per group. */
    protected static function groupedInterpretations(): bool
    {
        return array_filter(static::interpretations(), fn (array $range) => isset($range['on']) || isset($range['group'])) !== [];
    }

    public static function interpretation(int|float|null $total, array $answers = []): ?array
    {
        $ranges = static::interpretations();
        if (static::groupedInterpretations()) {
            $domains = static::domainScores($answers);
            $holding = array_filter($ranges, function (array $range) use ($total, $domains) {
                $value = isset($range['on']) ? ($domains[$range['on']]['score'] ?? null) : $total;

                return $value !== null && $value >= $range['min'] && $value <= $range['max'];
            });

            return $holding === [] ? null : end($holding);
        }
        if ($ranges === [] || $total === null || $total < $ranges[0]['min']) {
            return null;
        }
        foreach ($ranges as $range) {
            if ($total <= $range['max']) {
                return $range;
            }
        }

        return null;
    }

    /** True when the value is one of the options of the question. */
    public static function isValidAnswer(string $key, mixed $value): bool
    {
        foreach (static::questions() as $question) {
            if ($question['key'] === $key) {
                return match ($question['type']) {
                    'text' => is_string($value) && mb_strlen($value) <= self::TEXT_MAX,
                    'measure' => is_string($value) && preg_match('/^\d+(\.\d{1,'.max(1, $question['measure']['decimals']).'})?$/', $value) === 1
                        && ($question['measure']['decimals'] > 0 || ! str_contains($value, '.'))
                        && (float) $value >= $question['measure']['min'] && (float) $value <= $question['measure']['max'],
                    default => is_string($value) && array_key_exists($value, $question['options']),
                };
            }
        }

        return false;
    }

    /** What the page needs to compute the total while answering (option scores and ranges). */
    /** An answer as saved: a measure with the decimal point ("12,5" -> "12.5"), the rest trimmed (null: no answer). */
    public static function normalizeAnswer(string $key, mixed $value): ?string
    {
        $value = $value === null ? '' : trim((string) $value);
        if ($value === '') {
            return null;
        }
        $question = collect(static::questions())->firstWhere('key', $key);

        return ($question['type'] ?? null) === 'measure' ? str_replace(',', '.', $value) : $value;
    }

    public static function scoring(): array
    {
        return [
            'results' => array_map(fn (array $result) => ['op' => $result['op'], 'items' => $result['items'], 'factor' => $result['factor'] ?? 1, 'decimals' => $result['decimals']], static::results()),
            'main' => collect(static::results())->search(fn (array $result) => $result['main'] ?? false) ?: null,
            'scores' => collect(static::questions())->filter(fn (array $question) => $question['options'])->mapWithKeys(fn (array $question) => [
                $question['key'] => array_map(fn (array $option) => $option['score'], $question['options']),
            ])->all(),
            'required' => static::requiredKeys(),
            'percent' => static::percentOfAnswered(),
            'domains' => array_map(fn (array $domain) => ['items' => $domain['items'], 'sum' => $domain['sum'] ?? false, 'min' => max(1, $domain['min'] ?? 1)], static::domains()),
            'ranges' => static::interpretations(),
        ];
    }

    /** SI (1 point) / NO (0). */
    protected static function yesNo(int $number, string $text): array
    {
        return self::question($number, 'yesno', $text, ['si' => ['label' => 'SI', 'score' => 1], 'no' => ['label' => 'NO', 'score' => 0]]);
    }

    /** 0-10, scored with its value. */
    protected static function zeroToTen(int $number, string $text, ?string $hint = null): array
    {
        $options = [];
        foreach (range(0, 10) as $value) {
            $options[(string) $value] = ['label' => (string) $value, 'score' => $value];
        }

        return self::question($number, 'scale', $text, $options, $hint);
    }

    /** One answer among several: [[score, label], ...] (the score is also the value saved). */
    protected static function choice(int $number, string $text, array $options): array
    {
        $choices = [];
        foreach ($options as [$score, $label]) {
            $choices[(string) $score] = ['label' => $label, 'score' => $score];
        }

        return self::question($number, 'choice', $text, $choices);
    }

    /**
     * One statement among several, one under the other, scored by position (the first 0,
     * the next 1, ...): e.g. the sections of the Oswestry. An optional one may stay empty.
     */
    protected static function statements(int $number, string $text, array $labels, bool $optional = false, ?string $hint = null): array
    {
        $choices = [];
        foreach (array_values($labels) as $score => $label) {
            $choices[(string) $score] = ['label' => $label, 'score' => $score];
        }

        return ['optional' => $optional, 'stacked' => true] + self::question($number, 'choice', $text, $choices, $hint);
    }

    /**
     * One answer in one of the groups: $groups = [letter => [text, [[score, label], ...]]],
     * saved as "<letter><position>" (e.g. "b2").
     */
    protected static function groupedChoice(int $number, string $text, array $intro, array $groups): array
    {
        $options = [];
        $texts = [];
        foreach ($groups as $letter => [$groupText, $choices]) {
            $texts[$letter] = $groupText;
            foreach (array_values($choices) as $position => [$score, $label]) {
                $options[strtolower($letter).$position] = ['label' => $label, 'score' => $score, 'group' => $letter];
            }
        }

        return ['intro' => $intro, 'groups' => $texts] + self::question($number, 'choice', $text, $options);
    }

    /**
     * One answer among several, numbered 1, 2, 3... as on the paper form (the value saved),
     * each with its points: $labels and $points in the same order. $section: the text printed
     * before the question (e.g. the introduction of a group of questions).
     */
    protected static function coded(int $number, string $text, array $labels, array $points, ?string $section = null, bool $optional = false): array
    {
        $options = [];
        foreach (array_values($labels) as $index => $label) {
            $options[(string) ($index + 1)] = ['label' => $label, 'score' => $points[$index]];
        }

        return ['section' => $section, 'optional' => $optional] + self::question($number, 'choice', $text, $options);
    }

    /** A choice without points and without number (e.g. "Lato affetto"), saved in the column $key. */
    protected static function detail(string $key, string $text, array $labels): array
    {
        $options = [];
        foreach ($labels as $value => $label) {
            $options[$value] = ['label' => $label, 'score' => 0];
        }

        return ['key' => $key, 'number' => null] + self::question(0, 'choice', $text, $options);
    }

    /** A measure (number) in $unit, from $min to $max with up to $decimals decimals; not required. */
    protected static function measure(string $key, string $text, string $unit, float $min, float $max, int $decimals = 0, ?string $section = null, ?string $hint = null): array
    {
        return ['key' => $key, 'number' => null, 'optional' => true, 'section' => $section, 'hint' => $hint,
            'measure' => ['unit' => $unit, 'min' => $min, 'max' => $max, 'decimals' => $decimals]] + self::question(0, 'measure', $text, []);
    }

    /** Free text, not scored and not required. $section: the text printed before it. */
    protected static function text(string $key, string $text, ?string $section = null): array
    {
        return ['key' => $key, 'number' => null, 'optional' => true, 'section' => $section] + self::question(0, 'text', $text, []);
    }

    private static function question(int $number, string $type, string $text, array $options, ?string $hint = null): array
    {
        return ['key' => 'q'.$number, 'number' => $number, 'type' => $type, 'text' => $text, 'hint' => $hint, 'options' => $options, 'optional' => false, 'stacked' => false, 'intro' => [], 'groups' => [], 'section' => null, 'measure' => null, 'vas' => null];
    }
}
