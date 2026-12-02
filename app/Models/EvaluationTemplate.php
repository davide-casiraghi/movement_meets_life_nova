<?php

namespace App\Models;

use App\Support\TemplateHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * An evaluation sheet (Schede di valutazione): of "Le mie schede", or of the "Scale di
 * valutazione" (the library) (`library`). The library sheets shipped with the app have a `library_key` and
 * cannot be deleted; `patient_fillable` ones can be sent with "Invia questionario".
 * The default sheet is marked "Default" in the list.
 */
class EvaluationTemplate extends Model
{
    protected $fillable = ['name', 'content', 'is_default', 'library', 'patient_fillable'];

    protected $attributes = ['is_default' => false, 'library' => false, 'patient_fillable' => false];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'library' => 'boolean', 'patient_fillable' => 'boolean'];
    }

    /** "Le mie schede". */
    public function scopeMine(Builder $query): Builder
    {
        return $query->where('library', false);
    }

    /** The "Scale di valutazione". */
    public function scopeLibrary(Builder $query): Builder
    {
        return $query->where('library', true);
    }

    /** A sheet shipped with the app (by its key, e.g. "roland_morris"). */
    public static function standard(string $key): ?self
    {
        return static::query()->library()->where('library_key', $key)->first();
    }

    /** The sheets shipped with the app stay in the library. */
    public function isStandard(): bool
    {
        return $this->library && filled($this->library_key);
    }

    protected static function booted(): void
    {
        static::saving(fn (self $template) => $template->content = TemplateHtml::sanitize($template->content, images: true));
    }

    /** Placeholder text of the sheets until their real content is written. */
    public static function loremIpsum(): string
    {
        return '<h2>Lorem ipsum</h2><p>Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.</p>'
            .'<p>Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.</p>';
    }
}
