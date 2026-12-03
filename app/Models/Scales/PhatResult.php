<?php

namespace App\Models\Scales;

use App\Scales\Phat;

/** The results of the PHAT (table scale_phat). */
class PhatResult extends ScaleResult
{
    protected $table = 'scale_phat';

    public static function scale(): string
    {
        return Phat::class;
    }
}
