<?php

namespace App\Models\Scales;

use App\Scales\Kjoc;

/** The results of the KJOC (table scale_kjoc). */
class KjocResult extends ScaleResult
{
    protected $table = 'scale_kjoc';

    public static function scale(): string
    {
        return Kjoc::class;
    }
}
