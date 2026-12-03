<?php

namespace App\Scales;

use App\Models\StudioSetting;
use App\Support\Gestionale\Studio;

/** The "Scale di valutazione": the scales written in code, and which ones the patient can fill in. */
class Scales
{
    /** @var list<class-string<Scale>> */
    public const ALL = [
        RolandMorris::class,
        AchillesTendon::class,
    ];

    /** @return array<string, class-string<Scale>> key => scale */
    public static function all(): array
    {
        $scales = [];
        foreach (self::ALL as $scale) {
            $scales[$scale::key()] = $scale;
        }

        return $scales;
    }

    /** @return class-string<Scale>|null */
    public static function find(?string $key): ?string
    {
        return self::all()[$key] ?? null;
    }

    /**
     * Keys of the scales marked "Compilabile dal paziente": as set in the table of the
     * Scale di valutazione (studio settings), else the default of each scale.
     *
     * @return list<string>
     */
    public static function patientFillable(): array
    {
        $saved = Studio::get('patient_fillable_scales');
        $keys = is_array($saved)
            ? $saved
            : array_keys(array_filter(self::all(), fn (string $scale) => $scale::patientFillableByDefault()));

        return array_values(array_intersect(array_keys(self::all()), $keys));
    }

    public static function setPatientFillable(string $key, bool $fillable): void
    {
        $keys = array_diff(self::patientFillable(), [$key]);
        if ($fillable && self::find($key)) {
            $keys[] = $key;
        }

        $setting = StudioSetting::query()->first() ?? new StudioSetting;
        $setting->data = array_merge($setting->data ?? [], ['patient_fillable_scales' => array_values($keys)]);
        $setting->updated_by = auth()->id();
        $setting->save();
    }
}
