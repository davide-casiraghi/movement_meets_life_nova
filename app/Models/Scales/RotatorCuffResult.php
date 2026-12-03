<?php

namespace App\Models\Scales;

use App\Scales\RotatorCuff;

/** The results of the RC-QOL (table scale_rcqol). */
class RotatorCuffResult extends ScaleResult
{
    protected $table = 'scale_rcqol';

    public static function scale(): string
    {
        return RotatorCuff::class;
    }
}
