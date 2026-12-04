<?php

namespace App\Models\Scales;

use App\Scales\Ashworth;

/** The results of the Modified Ashworth Scale (table scale_mas). */
class AshworthResult extends ScaleResult
{
    protected $table = 'scale_mas';

    public static function scale(): string
    {
        return Ashworth::class;
    }
}
