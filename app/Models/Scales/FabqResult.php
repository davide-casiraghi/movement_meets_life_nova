<?php

namespace App\Models\Scales;

use App\Scales\Fabq;

/** The results of the FABQ (table scale_fabq). */
class FabqResult extends ScaleResult
{
    protected $table = 'scale_fabq';

    public static function scale(): string
    {
        return Fabq::class;
    }
}
