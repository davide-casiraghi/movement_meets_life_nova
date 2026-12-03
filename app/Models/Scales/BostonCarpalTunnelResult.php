<?php

namespace App\Models\Scales;

use App\Scales\BostonCarpalTunnel;

/** The results of the Boston Carpal Tunnel Questionnaire (table scale_bctq). */
class BostonCarpalTunnelResult extends ScaleResult
{
    protected $table = 'scale_bctq';

    public static function scale(): string
    {
        return BostonCarpalTunnel::class;
    }
}
