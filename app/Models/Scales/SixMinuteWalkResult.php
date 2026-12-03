<?php

namespace App\Models\Scales;

use App\Scales\SixMinuteWalk;

/** The results of the 6 Minute Walk Test (table scale_walk_6min). */
class SixMinuteWalkResult extends ScaleResult
{
    protected $table = 'scale_walk_6min';

    public static function scale(): string
    {
        return SixMinuteWalk::class;
    }
}
