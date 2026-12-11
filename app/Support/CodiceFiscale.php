<?php

namespace App\Support;

/**
 * Checks of the Italian fiscal code (codice fiscale).
 *
 * Individuals: 16 characters, with the last one a check character computed from
 * the first 15. "Omocodia" codes (digits replaced by letters) are accepted.
 * Companies and other bodies: 11 digits (same as the VAT number).
 */
class CodiceFiscale
{
    private const INDIVIDUAL_PATTERN = '/^[A-Z]{6}[0-9LMNPQRSTUV]{2}[A-EHLMPRST][0-9LMNPQRSTUV]{2}[A-Z][0-9LMNPQRSTUV]{3}[A-Z]$/';

    /** Values of the characters in odd positions (1st, 3rd, ...). */
    private const ODD_VALUES = [
        '0' => 1, '1' => 0, '2' => 5, '3' => 7, '4' => 9, '5' => 13, '6' => 15, '7' => 17, '8' => 19, '9' => 21,
        'A' => 1, 'B' => 0, 'C' => 5, 'D' => 7, 'E' => 9, 'F' => 13, 'G' => 15, 'H' => 17, 'I' => 19, 'J' => 21,
        'K' => 2, 'L' => 4, 'M' => 18, 'N' => 20, 'O' => 11, 'P' => 3, 'Q' => 6, 'R' => 8, 'S' => 12, 'T' => 14,
        'U' => 16, 'V' => 10, 'W' => 22, 'X' => 25, 'Y' => 24, 'Z' => 23,
    ];

    public static function normalize(?string $code): ?string
    {
        $code = strtoupper(preg_replace('/\s+/', '', (string) $code));

        return $code === '' ? null : $code;
    }

    public static function isValidIndividual(string $code): bool
    {
        $code = self::normalize($code) ?? '';

        if (! preg_match(self::INDIVIDUAL_PATTERN, $code)) {
            return false;
        }

        $sum = 0;

        for ($i = 0; $i < 15; $i++) {
            $char = $code[$i];
            $sum += $i % 2 === 0
                ? self::ODD_VALUES[$char]
                : (ctype_digit($char) ? (int) $char : ord($char) - ord('A'));
        }

        return chr(ord('A') + $sum % 26) === $code[15];
    }

    /** Month letters of the date of birth (A = January ... T = December). */
    private const MONTHS = 'ABCDEHLMPRST';

    /** "Omocodia": digits replaced by these letters (L = 0 ... V = 9) in the numeric positions. */
    private const OMOCODIA = 'LMNPQRSTUV';

    /** Positions of the digits (year, day, place), where omocodia may put letters. */
    private const DIGIT_POSITIONS = [6, 7, 9, 10, 12, 13, 14];

    /**
     * Date and place of birth written in a valid individual code; null if not valid.
     *
     * @return array{year: int, month: int, day: int, female: bool, place: string}|null
     */
    public static function birthData(string $code): ?array
    {
        $code = self::normalize($code) ?? '';
        if (! self::isValidIndividual($code)) {
            return null;
        }

        foreach (self::DIGIT_POSITIONS as $position) {
            $letter = strpos(self::OMOCODIA, $code[$position]);
            if ($letter !== false) {
                $code[$position] = (string) $letter;
            }
        }

        $day = (int) substr($code, 9, 2);

        return [
            'year' => (int) substr($code, 6, 2),
            'month' => strpos(self::MONTHS, $code[8]) + 1,
            'day' => $day > 40 ? $day - 40 : $day,
            'female' => $day > 40,
            'place' => substr($code, 11, 4),
        ];
    }

    /**
     * Why the code does not match the date and place of birth, or null when it does. $place: the
     * cadastral code of the municipality (null when not known, e.g. a municipality that no longer
     * exists), or 'Z' for a foreign country (its own code is not checked); $female null: not known.
     */
    public static function birthMismatch(string $code, \DateTimeInterface $birthDate, ?string $place, ?bool $female = null): ?string
    {
        $data = self::birthData($code);
        if ($data === null) {
            return null;
        }

        if ($data['year'] !== (int) $birthDate->format('y') || $data['month'] !== (int) $birthDate->format('n') || $data['day'] !== (int) $birthDate->format('j')) {
            return 'Il codice fiscale non corrisponde alla data di nascita indicata.';
        }

        if ($female !== null && $female !== $data['female']) {
            return 'Il codice fiscale non corrisponde al sesso registrato dallo studio: controlla di averlo scritto bene.';
        }

        $abroad = str_starts_with($data['place'], 'Z');
        if ($place === 'Z') {
            return $abroad ? null : 'Il codice fiscale indica una nascita in Italia, non all’estero.';
        }
        if ($abroad && $place !== null) {
            return 'Il codice fiscale indica una nascita all’estero, non in Italia.';
        }
        // Another current municipality (one merged or abolished is not in the list: not refused).
        if ($place !== null && $data['place'] !== strtoupper($place) && ComuniItaliani::isCurrentCode($data['place'])) {
            return 'Il codice fiscale non corrisponde al comune di nascita indicato.';
        }

        return null;
    }

    /** Fiscal code of a company or other body: 11 digits, or 16 characters for some bodies. */
    public static function isValidCompany(string $code): bool
    {
        $code = self::normalize($code) ?? '';

        return (bool) preg_match('/^[0-9]{11}$/', $code) || self::isValidIndividual($code);
    }
}
