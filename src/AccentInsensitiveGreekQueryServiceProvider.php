<?php

namespace AccentInsensitiveGreekQuery;

use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use PDO;

class AccentInsensitiveGreekQueryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(
            ConnectionEstablished::class,
            static function (ConnectionEstablished $event): void {
                $connection = $event->connection;

                if ($connection->getDriverName() !== 'sqlite') {
                    return;
                }

                $connection->getPdo()->sqliteCreateFunction(
                    'strip_greek_accents',
                    static fn (?string $text): string => GreekAccentNormalizer::normalize($text ?? ''),
                    1,
                    PDO::SQLITE_DETERMINISTIC,
                );

                $connection->getPdo()->sqliteCreateFunction(
                    'strip_greek_accents_case_sensitive',
                    static fn (?string $text): string => GreekAccentNormalizer::normalize($text ?? '', true),
                    1,
                    PDO::SQLITE_DETERMINISTIC,
                );
            },
        );
    }
}
