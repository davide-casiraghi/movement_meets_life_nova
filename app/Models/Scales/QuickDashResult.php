<?php

namespace App\Models\Scales;

use App\Scales\QuickDash;

/** The results of the QuickDASH (table scale_quickdash). */
class QuickDashResult extends ScaleResult
{
    protected $table = 'scale_quickdash';

    public static function scale(): string
    {
        return QuickDash::class;
    }
}
