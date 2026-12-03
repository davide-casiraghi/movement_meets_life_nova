<?php

namespace App\Models\Scales;

use App\Scales\RolandMorris;

/** The results of the Roland and Morris Disability Questionnaire (table scale_roland_morris). */
class RolandMorrisResult extends ScaleResult
{
    protected $table = 'scale_roland_morris';

    public static function scale(): string
    {
        return RolandMorris::class;
    }
}
