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
        Oswestry::class,
        Sf36::class,
        NeckDisability::class,
        QuickDash::class,
        Tampa::class,
        AchillesRupture::class,
        Womac::class,
        Koos::class,
        HamstringTendon::class,
        Hagos::class,
        GlutealTendon::class,
        Prwhe::class,
        BostonCarpalTunnel::class,
        Prtee::class,
        Kjoc::class,
        RotatorCuff::class,
        Fabq::class,
        CentralSensitization::class,
        Fash::class,
        Phat::class,
        Hoos::class,
        Cait::class,
        Lefs::class,
        StartBack::class,
        Tinetti::class,
        TrunkControl::class,
        FuglMeyer::class,
        Ashworth::class,
        Updrs::class,
        Barthel::class,
        TimedUpAndGo::class,
        TenMeterWalk::class,
        SixMinuteWalk::class,
        Piriformis::class,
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
        // Saved scale by scale (key => true/false): a scale added later starts from its default.
        $saved = Studio::get('patient_fillable_scales');
        $saved = is_array($saved) && ! array_is_list($saved) ? $saved : [];

        // Never the performance tests and the observed scales: the physiotherapist does them.
        return array_keys(array_filter(self::all(), fn (string $scale, string $key) => ! $scale::therapistOnly() && (bool) ($saved[$key] ?? $scale::patientFillableByDefault()), ARRAY_FILTER_USE_BOTH));
    }

    public static function setPatientFillable(string $key, bool $fillable): void
    {
        if (! self::find($key) || self::find($key)::therapistOnly()) {
            return;
        }
        $fillables = self::patientFillable();
        $map = [];
        foreach (array_keys(array_filter(self::all(), fn (string $scale) => ! $scale::therapistOnly())) as $scaleKey) {
            $map[$scaleKey] = $scaleKey === $key ? $fillable : in_array($scaleKey, $fillables, true);
        }

        $setting = StudioSetting::query()->first() ?? new StudioSetting;
        $setting->data = array_merge($setting->data ?? [], ['patient_fillable_scales' => $map]);
        $setting->updated_by = auth()->id();
        $setting->save();
    }
}
