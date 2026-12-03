<?php

namespace App\Models\Scales;

use App\Scales\Prwhe;

/** The results of the PRWHE (table scale_prwhe). */
class PrwheResult extends ScaleResult
{
    protected $table = 'scale_prwhe';

    public static function scale(): string
    {
        return Prwhe::class;
    }
}
