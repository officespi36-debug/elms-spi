<?php

namespace App\Database;

use Illuminate\Database\Schema\MySqlBuilder;
use Illuminate\Support\Facades\Cache;

/**
 * The Schema facade during web requests on MySQL (bound as "db.schema" in AppServiceProvider).
 *
 * Many controllers guard optional tables with Schema::hasTable() / hasColumn(). Each check is an
 * information_schema query, which costs a full network round-trip to the database (about 140 ms on
 * production), on every request. This builder remembers checks that found the table or column,
 * in the cache for a day. A missing table is never remembered, so a table created later is
 * found on the next check. Every migration run changes the version in the keys (see
 * AppServiceProvider), so a table dropped by a migration is not reported as existing.
 *
 * It is a real MySqlBuilder, so everything else behaves exactly as Laravel's own builder.
 */
class CachedSchemaBuilder extends MySqlBuilder
{
    public const VERSION_KEY = 'schema_exists_version';

    private const TTL_SECONDS = 86400;

    /** Checks already answered "exists" in this PHP process. */
    private static array $known = [];

    public function hasTable($table)
    {
        return $this->remember('t:' . $table, fn () => parent::hasTable($table));
    }

    public function hasColumn($table, $column)
    {
        return $this->remember("c:{$table}.{$column}", fn () => parent::hasColumn($table, $column));
    }

    public function hasColumns($table, array $columns)
    {
        return $this->remember("cs:{$table}." . implode(',', $columns), fn () => parent::hasColumns($table, $columns));
    }

    private function remember(string $check, \Closure $query): bool
    {
        try {
            $key = 'schema_exists:' . Cache::get(self::VERSION_KEY, 1) . ':' . $this->connection->getName()
                . ':' . $this->connection->getDatabaseName() . ':' . strtolower($check);

            if (isset(self::$known[$key])) {
                return true;
            }

            if (Cache::get($key) === true) {
                return self::$known[$key] = true;
            }
        } catch (\Throwable $e) {
            // Cache unavailable: ask the database.
            return (bool) $query();
        }

        $exists = (bool) $query();

        if ($exists) {
            self::$known[$key] = true;
            try {
                Cache::put($key, true, self::TTL_SECONDS);
            } catch (\Throwable $e) {
                // Not fatal: the next request checks again.
            }
        }

        return $exists;
    }
}
