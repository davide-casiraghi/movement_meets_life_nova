<?php

namespace App\Models\Scales;

use App\Scales\NeckDisability;

/** The results of the Neck Disability Index (table scale_ndi). */
class NeckDisabilityResult extends ScaleResult
{
    protected $table = 'scale_ndi';

    public static function scale(): string
    {
        return NeckDisability::class;
    }
}
