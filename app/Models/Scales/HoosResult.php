<?php

namespace App\Models\Scales;

use App\Scales\Hoos;

/** The results of the HOOS (table scale_hoos). */
class HoosResult extends ScaleResult
{
    protected $table = 'scale_hoos';

    public static function scale(): string
    {
        return Hoos::class;
    }
}
