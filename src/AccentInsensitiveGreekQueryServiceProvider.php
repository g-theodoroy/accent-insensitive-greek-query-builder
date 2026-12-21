<?php

namespace AccentInsensitiveGreekQuery;

use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use PDO;

/**
 * Registers the package's SQLite functions for use in accent-insensitive queries.
 */
class AccentInsensitiveGreekQueryServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap package services.
     *
     * Registers SQLite-compatible Unicode normalization functions for both
     * case-insensitive and case-sensitive searches whenever a SQLite connection
     * is established.
     *
     * @return void
     */
    public function boot(): void
    {
        /**
         * Register the package's SQLite UDFs when a SQLite connection is established.
         *
         * @param  ConnectionEstablished  $event  The connection establishment event.
         *
         * @return void
         */
        $registerSqliteFunctions = static function (ConnectionEstablished $event): void {
            $connection = $event->connection;

            if ($connection->getDriverName() !== 'sqlite') {
                return;
            }

            /**
             * Normalize a string for a case-insensitive SQLite query.
             *
             * @param  string|null  $text  The text to normalize.
             *
             * @return string The normalized text.
             */
            $normalize = static fn (?string $text): string => GreekAccentNormalizer::normalize($text ?? '');

            $connection->getPdo()->sqliteCreateFunction(
                'strip_greek_accents',
                $normalize,
                1,
                PDO::SQLITE_DETERMINISTIC,
            );

            /**
             * Normalize a string while preserving its letter case for SQLite.
             *
             * @param  string|null  $text  The text to normalize.
             *
             * @return string The normalized text.
             */
            $normalizeCaseSensitive = static fn (?string $text): string => GreekAccentNormalizer::normalize($text ?? '', true);

            $connection->getPdo()->sqliteCreateFunction(
                'strip_greek_accents_case_sensitive',
                $normalizeCaseSensitive,
                1,
                PDO::SQLITE_DETERMINISTIC,
            );
        };

        Event::listen(ConnectionEstablished::class, $registerSqliteFunctions);
    }
}
