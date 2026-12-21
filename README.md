# Accent Insensitive Greek Query Builder

A Composer package that builds accent-insensitive Greek text searches for Laravel queries.

## Installation

In this repository, the root Composer configuration installs the package from `packages/accent-insensitive-greek-query-builder` as a local path dependency. After publishing the package to Packagist, install it in another application with:

```bash
composer require g-theodoroy/accent-insensitive-greek-query-builder
```

Laravel automatically discovers the package service provider. For SQLite connections, it registers the `strip_greek_accents` SQL function.

## Usage

```php
use AccentInsensitiveGreekQuery\GreekAccentNormalizer;

$normalized = GreekAccentNormalizer::normalize('Περιγραφή με τόνο');
// περιγραφη με τονο
```

For database searches, `AccentInsensitiveGreekQueryBuilder::whereContainsAny()` adds a grouped, accent-insensitive contains search across the columns you provide. It is case-insensitive by default; pass `true` as the fourth argument to distinguish uppercase from lowercase. It uses Laravel's query grammar to wrap column names. SQLite uses registered normalization functions; MySQL and PostgreSQL use `LOWER` and `REPLACE`.

```php
use AccentInsensitiveGreekQuery\AccentInsensitiveGreekQueryBuilder;

AccentInsensitiveGreekQueryBuilder::whereContainsAny($query, $search, ['name', 'description']);

// Case-sensitive search:
AccentInsensitiveGreekQueryBuilder::whereContainsAny($query, $search, ['name', 'description'], true);
```
