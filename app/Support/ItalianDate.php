<?php

namespace App\Support;

/**
 * Dates written by the patients in the public pages as GG/MM/AAAA (birth-date-input component):
 * to the YYYY-MM-DD of the validation. Also accepts "." and "-" and YYYY-MM-DD itself.
 */
class ItalianDate
{
    /** "01/02/1980" → "1980-02-01"; anything else as it is (the validation refuses it). */
    public static function toIso(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);
        if (preg_match('/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/', $value, $match)) {
            return sprintf('%04d-%02d-%02d', $match[3], $match[2], $match[1]);
        }

        return $value;
    }
}
