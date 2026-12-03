<?php

namespace App\Models\Scales;

use App\Scales\Sf36;

/** The results of the SF-36 (table scale_sf36). */
class Sf36Result extends ScaleResult
{
    protected $table = 'scale_sf36';

    public static function scale(): string
    {
        return Sf36::class;
    }
}
