<?php

namespace App\Models\Scales;

use App\Scales\Fash;

/** The results of the FASH (table scale_fash). */
class FashResult extends ScaleResult
{
    protected $table = 'scale_fash';

    public static function scale(): string
    {
        return Fash::class;
    }
}
