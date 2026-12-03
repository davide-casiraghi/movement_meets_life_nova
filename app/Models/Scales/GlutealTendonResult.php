<?php

namespace App\Models\Scales;

use App\Scales\GlutealTendon;

/** The results of the VISA-G (table scale_visa_g). */
class GlutealTendonResult extends ScaleResult
{
    protected $table = 'scale_visa_g';

    public static function scale(): string
    {
        return GlutealTendon::class;
    }
}
