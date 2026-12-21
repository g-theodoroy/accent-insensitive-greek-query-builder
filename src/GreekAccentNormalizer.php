<?php

namespace AccentInsensitiveGreekQuery;

use Illuminate\Database\Grammar;
use LogicException;

class GreekAccentNormalizer
{
    /**
     * Remove Greek accent marks and lowercase text unless case sensitivity is requested.
     */
    public static function normalize(string $text, bool $caseSensitive = false): string
    {
        if (! $caseSensitive) {
            $text = mb_strtolower($text, 'UTF-8');
        }

        return strtr($text, self::accentMap($caseSensitive));
    }

    /**
     * Return the Greek accent-to-base-letter replacements used for normalization.
     *
     * @return array<string, string>
     */
    public static function accentMap(bool $preserveCase = false): array
    {
        $accentMap = [
            'ά' => 'α', 'έ' => 'ε', 'ή' => 'η',
            'ί' => 'ι', 'ϊ' => 'ι', 'ό' => 'ο',
            'ύ' => 'υ', 'ϋ' => 'υ', 'ώ' => 'ω',
            "\u{0300}" => '', "\u{0301}" => '', "\u{0308}" => '',
            "\u{0342}" => '',
        ];

        if (! $preserveCase) {
            return $accentMap;
        }

        return $accentMap + [
            'Ά' => 'Α', 'Έ' => 'Ε', 'Ή' => 'Η',
            'Ί' => 'Ι', 'Ϊ' => 'Ι', 'Ό' => 'Ο',
            'Ύ' => 'Υ', 'Ϋ' => 'Υ', 'Ώ' => 'Ω',
        ];
    }

    /**
     * Build a driver-specific SQL expression that normalizes a column.
     */
    public static function normalizedColumnExpression(
        string $column,
        string $driver,
        Grammar $grammar,
        bool $caseSensitive = false,
    ): string {
        if (! in_array($driver, ['sqlite', 'mysql', 'pgsql'], true)) {
            throw new LogicException("Greek accent normalization is not supported for the [{$driver}] database driver.");
        }

        $column = $grammar->wrap($column);

        if ($driver === 'sqlite') {
            $function = $caseSensitive ? 'strip_greek_accents_case_sensitive' : 'strip_greek_accents';

            return "{$function}({$column})";
        }

        $expression = $caseSensitive ? $column : "LOWER({$column})";

        foreach (self::accentMap($caseSensitive) as $accented => $unaccented) {
            $expression = "REPLACE({$expression}, '{$accented}', '{$unaccented}')";
        }

        return $expression;
    }
}
