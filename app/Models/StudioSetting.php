<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Settings of the practice (one row). Read them through App\Support\Gestionale\Studio,
 * which falls back to config/gestionale.php for what was never saved.
 */
class StudioSetting extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\Gestionale\Studio::flush());
        static::deleted(fn () => \App\Support\Gestionale\Studio::flush());
    }
}
