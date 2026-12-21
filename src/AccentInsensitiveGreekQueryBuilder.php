<?php

namespace AccentInsensitiveGreekQuery;

use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use LogicException;

class AccentInsensitiveGreekQueryBuilder
{
    /**
     * Add a grouped, accent-insensitive contains search across the given columns,
     * optionally preserving letter case.
     *
     * @param  list<string>  $columns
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

        return $query->where(function (Builder $query) use (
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
        });
    }
}
