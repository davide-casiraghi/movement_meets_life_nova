<?php

namespace App\Models\Scales;

use App\Scales\AchillesTendon;

/** The results of the Valutazione Tendinopatia Achillea (VISA-A-I) (table scale_achilles_tendon). */
class AchillesTendonResult extends ScaleResult
{
    protected $table = 'scale_achilles_tendon';

    public static function scale(): string
    {
        return AchillesTendon::class;
    }
}
