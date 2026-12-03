<?php

namespace App\Models\Scales;

use App\Scales\TrunkControl;

/** The results of the Trunk Control Test (table scale_tct). */
class TrunkControlResult extends ScaleResult
{
    protected $table = 'scale_tct';

    public static function scale(): string
    {
        return TrunkControl::class;
    }
}
