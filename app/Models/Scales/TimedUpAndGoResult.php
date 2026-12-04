<?php

namespace App\Models\Scales;

use App\Scales\TimedUpAndGo;

/** The results of the Timed Up and Go (table scale_tug). */
class TimedUpAndGoResult extends ScaleResult
{
    protected $table = 'scale_tug';

    public static function scale(): string
    {
        return TimedUpAndGo::class;
    }
}
