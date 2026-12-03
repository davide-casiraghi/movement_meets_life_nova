<?php

namespace App\Models\Scales;

use App\Scales\HamstringTendon;

/** The results of the VISA-H (table scale_visa_h). */
class HamstringTendonResult extends ScaleResult
{
    protected $table = 'scale_visa_h';

    public static function scale(): string
    {
        return HamstringTendon::class;
    }
}
