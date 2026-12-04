<?php

namespace App\Models\Scales;

use App\Scales\FuglMeyer;

/** The results of the Fugl-Meyer Assessment (table scale_fugl_meyer). */
class FuglMeyerResult extends ScaleResult
{
    protected $table = 'scale_fugl_meyer';

    public static function scale(): string
    {
        return FuglMeyer::class;
    }
}
