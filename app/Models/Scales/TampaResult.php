<?php

namespace App\Models\Scales;

use App\Scales\Tampa;

/** The results of the Tampa Scale of Kinesiophobia (table scale_tsk). */
class TampaResult extends ScaleResult
{
    protected $table = 'scale_tsk';

    public static function scale(): string
    {
        return Tampa::class;
    }
}
