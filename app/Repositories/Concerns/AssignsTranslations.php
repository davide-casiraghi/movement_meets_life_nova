<?php

namespace App\Repositories\Concerns;

use Illuminate\Database\Eloquent\Model;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

/**
 * Saves a translatable field (spatie/laravel-translatable) from the data of a form.
 *
 * - Admin forms send the main field ("title") in the fallback language (English)
 *   and one tab per other language ("title_it"): each goes to its own language.
 * - Public forms send only the main field, written in the language of the page.
 *
 * A language whose field is not sent keeps its current text.
 */
trait AssignsTranslations
{
    protected function assignTranslatable(Model $model, string $field, array $data): void
    {
        $fallback = config('app.fallback_locale');
        $otherLocales = array_values(array_diff(array_keys(LaravelLocalization::getSupportedLocales()), [$fallback]));
        $hasTabs = collect($otherLocales)->contains(fn (string $locale) => array_key_exists($field.'_'.$locale, $data));

        if (array_key_exists($field, $data)) {
            $model->setTranslation($field, $hasTabs ? $fallback : app()->getLocale(), $data[$field]);
        }

        foreach ($otherLocales as $locale) {
            if (array_key_exists($field.'_'.$locale, $data)) {
                $model->setTranslation($field, $locale, $data[$field.'_'.$locale]);
            }
        }
    }
}
