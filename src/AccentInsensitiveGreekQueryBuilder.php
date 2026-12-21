<?php

namespace AccentInsensitiveGreekQuery;

use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use LogicException;

/**
 * Provides fluent query helpers for accent-insensitive Greek text searches.
 */
class AccentInsensitiveGreekQueryBuilder
{
    /**
     * Add a grouped, accent-insensitive contains search across the given columns,
     * optionally preserving letter case.
     *
     * The generated constraint normalizes both the search text and each column
     * expression, then matches if the normalized search text appears anywhere in
     * a normalized column value.
     *
     * @param  Builder  $query  The Eloquent or query builder instance to constrain.
     * @param  string  $search  The text to search for.
     * @param  list<string>  $columns  The database column names to search.
     * @param  bool  $caseSensitive  Whether accent and letter-case distinctions should be preserved.
     *
     * @return Builder The same query builder instance with the grouped search constraint added.
     *
     * @throws InvalidArgumentException If no columns are provided.
     * @throws LogicException If the database driver does not support Greek accent search.
     */
    public static function whereContainsAny(
        Builder $query,
        string $search,
        array $columns,
        bool $caseSensitive = false,
    ): Builder {
        if ($columns === []) {
            throw new InvalidArgumentException('At least one column is required for Greek accent search.');
        }

        $connection = $query->getQuery()->getConnection();
        $driver = $connection->getDriverName();
        $positionFunction = match ($driver) {
            'sqlite', 'mysql' => 'instr',
            'pgsql' => 'strpos',
            default => throw new LogicException(
                "Greek accent search is not supported for the [{$driver}] database driver."
            ),
        };
        $normalized = GreekAccentNormalizer::normalize($search, $caseSensitive);
        $grammar = $connection->getQueryGrammar();

        /**
         * Apply the normalized search to each requested column with OR semantics.
         *
         * @param  Builder  $query  The grouped query builder instance.
         *
         * @return void
         */
        $searchConstraint = function (Builder $query) use (
            $columns,
            $caseSensitive,
            $driver,
            $grammar,
            $normalized,
            $positionFunction,
        ): void {
            foreach ($columns as $column) {
                $columnExpression = GreekAccentNormalizer::normalizedColumnExpression(
                    $column,
                    $driver,
                    $grammar,
                    $caseSensitive,
                );

                $positionExpression = $caseSensitive && $driver === 'mysql'
                    ? "INSTR(CAST({$columnExpression} AS BINARY), CAST(? AS BINARY))"
                    : "{$positionFunction}({$columnExpression}, ?)";

                $query->orWhereRaw("{$positionExpression} > 0", [$normalized]);
            }
        };

        return $query->where($searchConstraint);
    }
}
