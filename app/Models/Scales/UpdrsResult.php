<?php

namespace App\Models\Scales;

use App\Scales\Updrs;

/** The results of the UPDRS (table scale_updrs). */
class UpdrsResult extends ScaleResult
{
    protected $table = 'scale_updrs';

    public static function scale(): string
    {
        return Updrs::class;
    }
}
