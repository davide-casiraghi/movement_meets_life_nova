<?php

namespace App\Models\Scales;

use App\Scales\Koos;

/** The results of the KOOS (table scale_koos). */
class KoosResult extends ScaleResult
{
    protected $table = 'scale_koos';

    public static function scale(): string
    {
        return Koos::class;
    }
}
