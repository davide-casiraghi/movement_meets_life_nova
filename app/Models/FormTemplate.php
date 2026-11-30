<?php

namespace App\Models;

use App\Support\TemplateHtml;
use Illuminate\Database\Eloquent\Model;

/** Template of the Modulistica ("I miei moduli"); `content` is always sanitized HTML. */
class FormTemplate extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saving(fn (self $template) => $template->content = TemplateHtml::sanitize($template->content));
    }
}
