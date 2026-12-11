<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The Italian municipalities with their cadastral code (codice catastale, the 12th-15th characters
 * of a codice fiscale): resources/data/comuni-italiani.json, [name, province, code], from the ISTAT
 * list "Elenco dei comuni italiani" (istat.it, Codici statistici delle unità amministrative
 * territoriali), current municipalities only: one merged or abolished is not there.
 */
class ComuniItaliani
{
    /** @var array<int, array{0: string, 1: string, 2: string}>|null */
    private static ?array $all = null;

    /** @return array<int, array{0: string, 1: string, 2: string}> */
    public static function all(): array
    {
        return self::$all ??= json_decode((string) file_get_contents(resource_path('data/comuni-italiani.json')), true);
    }

    /** "Torino (TO)", for the list of the form. */
    public static function label(array $comune): string
    {
        return $comune[0].' ('.$comune[1].')';
    }

    /**
     * The municipality written by the patient: "Torino (TO)", or the name alone when only one has
     * it; accents, case and spaces do not count.
     *
     * @return array{0: string, 1: string, 2: string}|null
     */
    public static function find(string $text, ?string $province = null): ?array
    {
        if (preg_match('/^(.*?)\s*\(\s*([A-Za-z]{2})\s*\)\s*$/u', trim($text), $match)) {
            [$text, $province] = [$match[1], $match[2]];
        }

        $key = self::key($text);
        $found = array_values(array_filter(self::all(), fn (array $comune) => self::key($comune[0]) === $key
            && ($province === null || $province === '' || strcasecmp($comune[1], $province) === 0)));

        return count($found) === 1 ? $found[0] : null;
    }

    /** Whether more municipalities have that name (e.g. Samone TO and TN). */
    public static function ambiguous(string $name): bool
    {
        $key = self::key($name);

        return count(array_filter(self::all(), fn (array $comune) => self::key($comune[0]) === $key)) > 1;
    }

    /** Whether the cadastral code is of a current municipality. */
    public static function isCurrentCode(string $code): bool
    {
        static $codes = null;
        $codes ??= array_flip(array_column(self::all(), 2));

        return isset($codes[strtoupper($code)]);
    }

    private static function key(string $name): string
    {
        return preg_replace('/[^a-z0-9]+/', '', Str::lower(Str::ascii($name)));
    }
}
