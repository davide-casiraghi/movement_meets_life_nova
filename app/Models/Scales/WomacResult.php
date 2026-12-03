<?php

namespace App\Models\Scales;

use App\Scales\Womac;

/** The results of the WOMAC (table scale_womac). */
class WomacResult extends ScaleResult
{
    protected $table = 'scale_womac';

    public static function scale(): string
    {
        return Womac::class;
    }
}
