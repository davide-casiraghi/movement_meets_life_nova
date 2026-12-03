<?php

namespace App\Models\Scales;

use App\Scales\Tinetti;

/** The results of the Tinetti scale (table scale_tinetti). */
class TinettiResult extends ScaleResult
{
    protected $table = 'scale_tinetti';

    public static function scale(): string
    {
        return Tinetti::class;
    }
}
