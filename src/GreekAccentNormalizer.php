<?php

namespace AccentInsensitiveGreekQuery;

use Illuminate\Database\Grammar;
use LogicException;

/**
 * Normalizes Greek text and creates database-specific SQL expressions for
 * accent-insensitive comparisons.
 */
class GreekAccentNormalizer
{
    /**
     * Normalize Greek text for use in a comparison.
     *
     * Accent marks and combining diacritics are removed. Unless case sensitivity
     * is requested, the text is converted to lowercase with UTF-8-aware Unicode
     * lowercase conversion before accented characters are replaced.
     *
     * @param  string  $text  The Greek text to normalize.
     * @param  bool  $caseSensitive  Whether uppercase and lowercase letters should remain distinct.
     *
     * @return string The normalized text.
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
     * @param  bool  $preserveCase  Whether the map should include uppercase accented
     *                               Greek letters and their unaccented equivalents.
     *
     * @return array<string, string> A mapping of accented characters or combining
     *                               marks to their normalized replacements.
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
     * Build a driver-specific SQL expression that normalizes a database column.
     *
     * SQLite uses one of the package's registered scalar functions. MySQL and
     * PostgreSQL use nested REPLACE expressions, with LOWER applied when
     * case-insensitive matching is requested.
     *
     * @param  string  $column  The column name or qualified column reference to wrap.
     * @param  string  $driver  The database driver name, such as sqlite, mysql, or pgsql.
     * @param  Grammar  $grammar  The connection's SQL grammar used to safely wrap the column.
     * @param  bool  $caseSensitive  Whether the expression should preserve letter case.
     *
     * @return string A SQL expression that produces normalized column values.
     *
     * @throws LogicException If the database driver is unsupported.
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
