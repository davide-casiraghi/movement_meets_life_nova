<?php

namespace App\Models\Scales;

use App\Scales\Hagos;

/** The results of the HAGOS (table scale_hagos). */
class HagosResult extends ScaleResult
{
    protected $table = 'scale_hagos';

    public static function scale(): string
    {
        return Hagos::class;
    }
}
