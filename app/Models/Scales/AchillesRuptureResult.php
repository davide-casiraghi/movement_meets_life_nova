<?php

namespace App\Models\Scales;

use App\Scales\AchillesRupture;

/** The results of the Achilles tendon Total Rupture Score (table scale_atrs). */
class AchillesRuptureResult extends ScaleResult
{
    protected $table = 'scale_atrs';

    public static function scale(): string
    {
        return AchillesRupture::class;
    }
}
