<?php

namespace App\Models\Scales;

use App\Scales\Cait;

/** The results of the CAIT (table scale_cait). */
class CaitResult extends ScaleResult
{
    protected $table = 'scale_cait';

    public static function scale(): string
    {
        return Cait::class;
    }
}
