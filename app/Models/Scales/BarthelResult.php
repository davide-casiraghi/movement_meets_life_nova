<?php

namespace App\Models\Scales;

use App\Scales\Barthel;

/** The results of the Barthel Index (table scale_barthel). */
class BarthelResult extends ScaleResult
{
    protected $table = 'scale_barthel';

    public static function scale(): string
    {
        return Barthel::class;
    }
}
