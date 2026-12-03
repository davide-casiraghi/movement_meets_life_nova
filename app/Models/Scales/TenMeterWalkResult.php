<?php

namespace App\Models\Scales;

use App\Scales\TenMeterWalk;

/** The results of the 10 Meter Walk Test (table scale_walk_10m). */
class TenMeterWalkResult extends ScaleResult
{
    protected $table = 'scale_walk_10m';

    public static function scale(): string
    {
        return TenMeterWalk::class;
    }
}
