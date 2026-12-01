<?php

namespace App\Models;

use App\Contracts\ContainsHealthData;
use App\Models\Concerns\LogsDataAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A body chart of a patient: lines ("path") and texts drawn on the body outline,
 * in the coordinates of a WIDTH x HEIGHT drawing. Health data: encrypted.
 */
class BodyChart extends Model implements ContainsHealthData
{
    use LogsDataAccess;

    public const WIDTH = 1200;

    public const HEIGHT = 880;

    public const WIDTHS = [3, 6, 12];

    public const COLORS = ['#000000', '#ffffff', '#4f7cff', '#8e0aa8', '#e60000', '#f26b00', '#e8dc00', '#5ef25e', '#00b31b'];

    protected $fillable = ['patient_id', 'elements', 'created_by'];

    protected $hidden = ['elements'];

    protected function casts(): array
    {
        return ['elements' => 'encrypted:array'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /**
     * Keeps only well-formed elements: lines with points inside the drawing, texts
     * up to 200 characters, colours from the palette, sane widths and opacities.
     *
     * @return list<array<string, mixed>>
     */
    public static function clean(mixed $elements): array
    {
        if (! is_array($elements)) {
            return [];
        }

        $number = fn ($value, float $min, float $max) => is_numeric($value) ? round(min($max, max($min, (float) $value)), 1) : null;
        $clean = [];

        foreach (array_slice(array_values($elements), 0, 1000) as $element) {
            if (! is_array($element) || ! in_array($element['color'] ?? null, self::COLORS, true)) {
                continue;
            }

            $opacity = $number($element['opacity'] ?? 1, 0.1, 1) ?? 1.0;

            if (($element['type'] ?? null) === 'path' && is_array($element['points'] ?? null)) {
                $points = [];
                foreach (array_slice($element['points'], 0, 3000) as $point) {
                    $x = is_array($point) ? $number($point[0] ?? null, 0, self::WIDTH) : null;
                    $y = is_array($point) ? $number($point[1] ?? null, 0, self::HEIGHT) : null;
                    if ($x !== null && $y !== null) {
                        $points[] = [$x, $y];
                    }
                }
                if ($points !== []) {
                    $clean[] = ['type' => 'path', 'points' => $points, 'color' => $element['color'], 'width' => in_array((int) ($element['width'] ?? 0), self::WIDTHS, true) ? (int) $element['width'] : 6, 'opacity' => $opacity];
                }
            } elseif (($element['type'] ?? null) === 'text') {
                $text = trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string) ($element['text'] ?? '')), 0, 200));
                $x = $number($element['x'] ?? null, 0, self::WIDTH);
                $y = $number($element['y'] ?? null, 0, self::HEIGHT);
                if ($text !== '' && $x !== null && $y !== null) {
                    $clean[] = ['type' => 'text', 'text' => $text, 'x' => $x, 'y' => $y, 'color' => $element['color'], 'size' => (int) ($number($element['size'] ?? 24, 10, 60) ?? 24), 'opacity' => $opacity];
                }
            }
        }

        return $clean;
    }
}
