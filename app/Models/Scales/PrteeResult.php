<?php

namespace App\Models\Scales;

use App\Scales\Prtee;

/** The results of the PRTEE (table scale_prtee). */
class PrteeResult extends ScaleResult
{
    protected $table = 'scale_prtee';

    public static function scale(): string
    {
        return Prtee::class;
    }
}
