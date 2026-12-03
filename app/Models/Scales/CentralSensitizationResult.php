<?php

namespace App\Models\Scales;

use App\Scales\CentralSensitization;

/** The results of the CSI (table scale_csi). */
class CentralSensitizationResult extends ScaleResult
{
    protected $table = 'scale_csi';

    public static function scale(): string
    {
        return CentralSensitization::class;
    }
}
