<?php

namespace App\Models\Scales;

use App\Scales\StartBack;

/** The results of the STarT Back Screening Tool (table scale_sbst). */
class StartBackResult extends ScaleResult
{
    protected $table = 'scale_sbst';

    public static function scale(): string
    {
        return StartBack::class;
    }
}
