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
 * A question: ['key' => 'q1', 'number' => 1, 'type' => 'yesno'|'scale'|'choice',
 * 'text' => ..., 'hint' => ?string, 'options' => [value => ['label' => ..., 'score' => int]]].
 * The answer saved is the value of the chosen option.
 */
abstract class Scale
{
    abstract public static function key(): string;

    abstract public static function name(): string;

    /** When the scale was last changed (Y-m-d), shown as "Ultima modifica". */
    abstract public static function updatedOn(): string;

    /** @return class-string<ScaleResult> */
    abstract public static function model(): string;

    /** @return list<array{key: string, number: int, type: string, text: string, hint: ?string, options: array<string, array{label: string, score: int}>}> */
    abstract public static function questions(): array;

    /** Default of "Compilabile dal paziente". */
    public static function patientFillableByDefault(): bool
    {
        return false;
    }

    /** "INTERPRETAZIONE DEL RISULTATO": @return list<array{min: int, max: int, label: string, text: string}> */
    public static function interpretations(): array
    {
        return [];
    }

    /** @return list<string> the keys of the questions (also the columns of the table) */
    public static function questionKeys(): array
    {
        return array_column(static::questions(), 'key');
    }

    public static function maxScore(): int
    {
        return array_sum(array_map(fn (array $question) => max(array_column($question['options'], 'score')), static::questions()));
    }

    /** The total of the answers given (unanswered questions count 0). */
    public static function score(array $answers): int
    {
        $total = 0;
        foreach (static::questions() as $question) {
            $value = $answers[$question['key']] ?? null;
            if ($value !== null && isset($question['options'][$value])) {
                $total += $question['options'][$value]['score'];
            }
        }

        return $total;
    }

    /** @return array{min: int, max: int, label: string, text: string}|null */
    public static function interpretation(int $total): ?array
    {
        foreach (static::interpretations() as $range) {
            if ($total >= $range['min'] && $total <= $range['max']) {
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
                return is_string($value) && array_key_exists($value, $question['options']);
            }
        }

        return false;
    }

    /** What the page needs to compute the total while answering (option scores and ranges). */
    public static function scoring(): array
    {
        return [
            'scores' => collect(static::questions())->mapWithKeys(fn (array $question) => [
                $question['key'] => array_map(fn (array $option) => $option['score'], $question['options']),
            ])->all(),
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

    /** One answer among several: [score => label]. */
    protected static function choice(int $number, string $text, array $options): array
    {
        $choices = [];
        foreach ($options as $score => $label) {
            $choices[(string) $score] = ['label' => $label, 'score' => (int) $score];
        }

        return self::question($number, 'choice', $text, $choices);
    }

    private static function question(int $number, string $type, string $text, array $options, ?string $hint = null): array
    {
        return ['key' => 'q'.$number, 'number' => $number, 'type' => $type, 'text' => $text, 'hint' => $hint, 'options' => $options];
    }
}
