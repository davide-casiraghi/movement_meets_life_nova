<?php

namespace App\Models;

use App\Support\TemplateHtml;
use Illuminate\Database\Eloquent\Model;

/**
 * An exercise sheet of "Esercizi", written in the editor of the Modulistica; `content` is always
 * sanitized HTML. Classified by Categoria > Sottocategoria > Ambito (App\Support\Gestionale\ExerciseAreas).
 * No patient data: a library of the practice.
 */
class Exercise extends Model
{
    protected $fillable = ['name', 'category', 'subcategory', 'area', 'content'];

    protected static function booted(): void
    {
        static::saving(fn (self $exercise) => $exercise->content = TemplateHtml::sanitize($exercise->content, images: true));
    }
}
