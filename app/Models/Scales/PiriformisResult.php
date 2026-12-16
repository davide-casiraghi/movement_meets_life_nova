<?php

namespace App\Models\Scales;

use App\Scales\Piriformis;

/** The results of the score of the piriformis muscle syndrome (table scale_pms). */
class PiriformisResult extends ScaleResult
{
    protected $table = 'scale_pms';

    public static function scale(): string
    {
        return Piriformis::class;
    }
}
