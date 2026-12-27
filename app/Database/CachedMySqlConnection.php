<?php

namespace App\Database;

use Closure;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The MySQL connection during web requests (see AppServiceProvider).
 *
 * The production database is far from the web server: every query costs about 140 ms. Most pages
 * read the same catalogue again and again (courses, modules, lessons, majors, quizzes), so this
 * connection remembers those reads in the cache.
 *
 * A stored result is used only while no table it was read from has changed: every write through
 * this application gives the table a new version, and a result carries the versions it was read
 * with. The time limit covers changes made outside the application.
 *
 * Only shared tables are listed. Queries that touch anything personal (users, enrollments,
 * progress, grades, payments, ...) always go to the database, and so does everything inside a
 * transaction, locking reads and SQL whose answer depends on the moment.
 *
 * Separately, a page that asks exactly the same question twice while it is being built (several
 * services load the student's progress) gets the first answer again, unless it wrote something.
 */
class CachedMySqlConnection extends MySqlConnection
{
    private const TABLES = [
        'academic_years', 'chapters', 'course_grade_rules', 'course_materials', 'courses', 'deadlines', 'departments', 'faculties',
        'lessons', 'majors', 'modules', 'questions', 'quizzes', 'semesters', 'skill_exercise_items', 'skill_exercises', 'subjects',
    ];

    private const TTL_SECONDS = 900;

    /** Larger results are not worth reading from disk. */
    private const MAX_ROWS = 500;

    /** How long an answer may be repeated within one page; streamed responses stay open for longer. */
    private const REPEAT_SECONDS = 2.0;

    /** @var array<string, array{float, array}> */
    private array $answers = [];

    /** Tables written inside the open transaction; other requests see them after the commit. */
    private array $written = [];

    public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
    {
        if (self::isEmptyByDesign($query)) {
            return [];
        }

        $read = fn () => parent::select($query, $bindings, $useReadPdo, $fetchUsing);

        if ($this->transactions > 0 || $this->pretending() || $fetchUsing !== [] || ! self::isPlainRead($query)) {
            return $read();
        }

        if (! ($tables = self::sharedTables($query)) || self::hasMoment($bindings)) {
            return $this->once($query, $bindings, $read);
        }

        try {
            $key = 'db_read:' . hash('xxh128', $this->getDatabaseName() . '|' . $query . '|' . serialize($this->prepareBindings($bindings)));
            // Before the read: a write that happens meanwhile makes this result old.
            $versions = $this->versions($tables);
            $stored = Cache::get($key);
        } catch (\Throwable) {
            return $read();
        }

        if (is_array($stored) && ($stored['versions'] ?? null) === $versions) {
            return array_map(fn (array $row) => (object) $row, $stored['rows']);
        }

        $rows = $read();

        if (count($rows) <= self::MAX_ROWS) {
            // Rows are kept as arrays: the cache does not restore objects.
            rescue(fn () => Cache::put($key, ['versions' => $versions, 'rows' => array_map(fn ($row) => (array) $row, $rows)], self::TTL_SECONDS), null, false);
        }

        return $rows;
    }

    /** Every statement passes here. */
    protected function run($query, $bindings, Closure $callback)
    {
        $isRead = preg_match('/^\s*(select|show|set|explain|describe)\b/i', $query) === 1;
        $written = $isRead ? [] : self::namedTables($query);
        if (! $isRead) {
            $this->answers = [];
        }

        try {
            return parent::run($query, $bindings, $callback);
        } finally {
            // Also after an error: a statement can fail after it changed rows.
            if ($written !== []) {
                $this->transactions > 0 ? $this->written = array_merge($this->written, $written) : $this->forget($written);
            }
        }
    }

    protected function fireConnectionEvent($event)
    {
        if ($event === 'committed' && $this->transactions === 0 && $this->written !== []) {
            $this->forget($this->written);
            $this->written = [];
        }

        return parent::fireConnectionEvent($event);
    }

    /** One answer per question while a page is being built. */
    private function once(string $query, array $bindings, Closure $read): array
    {
        if (app()->runningInConsole() || ! request()->isMethod('GET')) {
            return $read();
        }

        $key = $query . '|' . serialize($this->prepareBindings($bindings));
        [$time, $rows] = $this->answers[$key] ?? [0.0, []];

        if (microtime(true) - $time > self::REPEAT_SECONDS) {
            $rows = $read();
            $this->answers[$key] = [microtime(true), $rows];
        }

        return array_map(fn ($row) => is_object($row) ? clone $row : $row, $rows);
    }

    /** Laravel writes "0 = 1" for whereIn() with an empty list. A plain list query with it has no rows. */
    private static function isEmptyByDesign(string $query): bool
    {
        return preg_match('/^select (?:distinct )?(?:\*|`\w+`(?:, `\w+`)*) from `\w+` where (?:[^()]*? and )?0 = 1(?: and [^()]*?)?(?: order by [^()]*)?$/', $query) === 1
            && preg_match('/\bor\b|\bunion\b/i', $query) !== 1;
    }

    /** Not a locking read, and not SQL whose answer depends on the moment or the connection. */
    private static function isPlainRead(string $query): bool
    {
        return preg_match('/^\s*select\b/i', $query) === 1
            && preg_match('/\b(for update|lock in share mode|for share|now|rand|uuid|curdate|curtime|current_timestamp|current_date|sysdate|unix_timestamp|last_insert_id|connection_id|found_rows|information_schema)\b/i', $query) !== 1;
    }

    /** The tables of a query when all of them are shared, otherwise an empty list. */
    private static function sharedTables(string $query): array
    {
        $sources = preg_match_all('/\b(?:from|join)\s+(\(|`?\w+`?(?:\.`?\w+`?)?)/i', $query, $found);
        if (! $sources || preg_match('/\bfrom\s+`?\w+`?(?:\s+(?:as\s+)?`?\w+`?)?\s*,/i', $query) === 1) {
            return [];
        }

        $tables = array_values(array_unique(array_map(
            fn (string $name) => strtolower(trim($name, '`')),
            array_filter($found[1], fn (string $name) => $name !== '('),
        )));
        sort($tables);

        return array_diff($tables, self::TABLES) === [] ? $tables : [];
    }

    /** "Due after this second" is a new question every time; storing its answer is useless. */
    private static function hasMoment(array $bindings): bool
    {
        foreach ($bindings as $value) {
            if ($value instanceof \DateTimeInterface || (is_string($value) && preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d/', $value) === 1)) {
                return true;
            }
        }

        return false;
    }

    /** The shared tables a statement may change. */
    private static function namedTables(string $query): array
    {
        // Deleting a course, a major or a teacher also deletes rows in other tables (foreign keys).
        if (preg_match('/^\s*delete\b.*?\bfrom\s+`?(\w+)`?/is', $query, $found) === 1 && in_array(strtolower($found[1]), ['users', ...self::TABLES], true)) {
            return self::TABLES;
        }

        return array_values(array_filter(self::TABLES, fn (string $table) => preg_match('/\b' . $table . '\b/i', $query) === 1));
    }

    /** Changes whenever this application writes to one of these shared tables. @return array<string, string> */
    public function sharedVersions(array $tables): array
    {
        return $this->versions(array_intersect($tables, self::TABLES));
    }

    /** @return array<string, string> */
    private function versions(array $tables): array
    {
        $versions = [];
        foreach ($tables as $table) {
            $versions[$table] = (string) Cache::rememberForever($this->versionKey($table), fn () => Str::random(12));
        }

        return $versions;
    }

    private function forget(array $tables): void
    {
        foreach (array_unique($tables) as $table) {
            rescue(fn () => Cache::forever($this->versionKey($table), Str::random(12)), null, false);
        }
    }

    private function versionKey(string $table): string
    {
        return 'db_version:' . $this->getDatabaseName() . ':' . $table;
    }
}
