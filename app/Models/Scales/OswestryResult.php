<?php

namespace App\Models\Scales;

use App\Scales\Oswestry;

/** The results of the Oswestry Disability Index (table scale_oswestry). */
class OswestryResult extends ScaleResult
{
    protected $table = 'scale_oswestry';

    public static function scale(): string
    {
        return Oswestry::class;
    }
}
