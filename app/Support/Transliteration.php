<?php

namespace App\Support;

class Transliteration
{
    /**
     * Display a text value in the script that matches the active locale.
     *
     * Serbian Cyrillic locale shows Cyrillic; Serbian Latin and all other
     * locales show Latin script. Existing Cyrillic or Latin text is converted
     * as needed, so the operation always produces the expected script.
     */
    public static function forLocale(?string $value, ?string $locale = null): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $locale ??= app()->getLocale();

        return $locale === 'sr_Cyrl'
            ? static::toCyrillic($value)
            : static::toLatin($value);
    }

    public static function canonical(?string $value): ?string
    {
        return $value === null ? null : static::toLatin($value);
    }

    /**
     * Build script and case variants so database searches match diacritics
     * regardless of how the stored text was capitalised.
     *
     * @return list<string>
     */
    public static function searchVariants(string $value): array
    {
        $canonical = static::toLatin($value);

        return array_values(array_unique([
            $canonical,
            mb_strtolower($canonical),
            mb_strtoupper($canonical),
            mb_convert_case($canonical, MB_CASE_TITLE),
        ]));
    }

    /**
     * Convert Serbian Latin text to Serbian Cyrillic.
     */
    public static function toCyrillic(string $value): string
    {
        return strtr($value, [
            'Dž' => 'Џ', 'DŽ' => 'Џ', 'dž' => 'џ',
            'Lj' => 'Љ', 'LJ' => 'Љ', 'lj' => 'љ',
            'Nj' => 'Њ', 'NJ' => 'Њ', 'nj' => 'њ',
            'A' => 'А', 'a' => 'а',
            'B' => 'Б', 'b' => 'б',
            'C' => 'Ц', 'c' => 'ц',
            'Č' => 'Ч', 'č' => 'ч',
            'Ć' => 'Ћ', 'ć' => 'ћ',
            'D' => 'Д', 'd' => 'д',
            'Đ' => 'Ђ', 'đ' => 'ђ',
            'E' => 'Е', 'e' => 'е',
            'F' => 'Ф', 'f' => 'ф',
            'G' => 'Г', 'g' => 'г',
            'H' => 'Х', 'h' => 'х',
            'I' => 'И', 'i' => 'и',
            'J' => 'Ј', 'j' => 'ј',
            'K' => 'К', 'k' => 'к',
            'L' => 'Л', 'l' => 'л',
            'M' => 'М', 'm' => 'м',
            'N' => 'Н', 'n' => 'н',
            'O' => 'О', 'o' => 'о',
            'P' => 'П', 'p' => 'п',
            'R' => 'Р', 'r' => 'р',
            'S' => 'С', 's' => 'с',
            'Š' => 'Ш', 'š' => 'ш',
            'T' => 'Т', 't' => 'т',
            'U' => 'У', 'u' => 'у',
            'V' => 'В', 'v' => 'в',
            'Z' => 'З', 'z' => 'з',
            'Ž' => 'Ж', 'ž' => 'ж',
        ]);
    }

    /**
     * Convert Serbian Cyrillic text to Serbian Latin.
     */
    public static function toLatin(string $value): string
    {
        $characters = mb_str_split($value);
        $result = '';
        $length = count($characters);

        foreach ($characters as $index => $character) {
            $next = $characters[$index + 1] ?? null;
            $nextIsUppercase = $next !== null
                && $next !== mb_strtolower($next)
                && $next === mb_strtoupper($next);

            $result .= match ($character) {
                'Љ' => $nextIsUppercase ? 'LJ' : 'Lj',
                'Њ' => $nextIsUppercase ? 'NJ' : 'Nj',
                'Џ' => $nextIsUppercase ? 'DŽ' : 'Dž',
                'љ' => 'lj',
                'њ' => 'nj',
                'џ' => 'dž',
                'А' => 'A', 'а' => 'a',
                'Б' => 'B', 'б' => 'b',
                'В' => 'V', 'в' => 'v',
                'Г' => 'G', 'г' => 'g',
                'Д' => 'D', 'д' => 'd',
                'Ђ' => 'Đ', 'ђ' => 'đ',
                'Е' => 'E', 'е' => 'e',
                'Ж' => 'Ž', 'ж' => 'ž',
                'З' => 'Z', 'з' => 'z',
                'И' => 'I', 'и' => 'i',
                'Ј' => 'J', 'ј' => 'j',
                'К' => 'K', 'к' => 'k',
                'Л' => 'L', 'л' => 'l',
                'М' => 'M', 'м' => 'm',
                'Н' => 'N', 'н' => 'n',
                'О' => 'O', 'о' => 'o',
                'П' => 'P', 'п' => 'p',
                'Р' => 'R', 'р' => 'r',
                'С' => 'S', 'с' => 's',
                'Т' => 'T', 'т' => 't',
                'Ћ' => 'Ć', 'ћ' => 'ć',
                'У' => 'U', 'у' => 'u',
                'Ф' => 'F', 'ф' => 'f',
                'Х' => 'H', 'х' => 'h',
                'Ц' => 'C', 'ц' => 'c',
                'Ч' => 'Č', 'ч' => 'č',
                'Ш' => 'Š', 'ш' => 'š',
                default => $character,
            };
        }

        return $result;
    }
}
