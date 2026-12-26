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
 * The first check after a deploy (empty cache) reads the names of all tables and columns in one
 * query, instead of one query for each guard.
 *
 * It is a real MySqlBuilder, so everything else behaves exactly as Laravel's own builder.
 */
class CachedSchemaBuilder extends MySqlBuilder
{
    public const VERSION_KEY = 'schema_exists_version';

    private const TTL_SECONDS = 86400;

    /** Checks already answered "exists" in this PHP process. */
    private static array $known = [];

    /** @var array<string, array<string, array<string, int>>> Names read in this PHP process: key => table => columns. */
    private static array $names = [];

    public function hasTable($table)
    {
        return $this->remember('t:' . $table, fn () => $this->isNamed($table) || parent::hasTable($table));
    }

    public function hasColumn($table, $column)
    {
        return $this->remember("c:{$table}.{$column}", fn () => $this->isNamed($table, [$column]) || parent::hasColumn($table, $column));
    }

    public function hasColumns($table, array $columns)
    {
        return $this->remember("cs:{$table}." . implode(',', $columns), fn () => $this->isNamed($table, $columns) || parent::hasColumns($table, $columns));
    }

    /** Whether the stored list names the table and columns. "No" only means: ask the database. */
    private function isNamed(string $table, array $columns = []): bool
    {
        try {
            $key = 'schema_names:' . Cache::get(self::VERSION_KEY, 1) . ':' . $this->connection->getName()
                . ':' . $this->connection->getDatabaseName();
            $names = self::$names[$key] ??= Cache::remember($key, self::TTL_SECONDS, function () {
                $rows = $this->connection->select(
                    "select c.table_name as t, c.column_name as c from information_schema.columns c join information_schema.tables b"
                    . " on b.table_schema = c.table_schema and b.table_name = c.table_name"
                    . " where c.table_schema = ? and b.table_type in ('BASE TABLE', 'SYSTEM VERSIONED')",
                    [$this->connection->getDatabaseName()]
                );
                $names = [];
                foreach ($rows as $row) {
                    $names[strtolower($row->t)][strtolower($row->c)] = 1;
                }

                return $names;
            });
        } catch (\Throwable) {
            return false;
        }

        $known = $names[strtolower($this->connection->getTablePrefix() . $table)] ?? null;

        return $known !== null && array_diff(array_map('strtolower', $columns), array_keys($known)) === [];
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
