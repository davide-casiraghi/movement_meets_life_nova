<?php

namespace App\Models\Scales;

use App\Scales\Lefs;

/** The results of the LEFS (table scale_lefs). */
class LefsResult extends ScaleResult
{
    protected $table = 'scale_lefs';

    public static function scale(): string
    {
        return Lefs::class;
    }
}
