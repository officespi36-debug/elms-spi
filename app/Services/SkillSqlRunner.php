<?php

namespace App\Services;

use App\Exceptions\SkillSqlError;
use PDO;

/** Runs a student's SELECT on the small tables of an exercise, in a SQLite database held only in memory. */
class SkillSqlRunner
{
    private const MAX_ROWS = 100;

    /** Tables read inside each other. The tables have a few rows, so this keeps every query short. */
    private const MAX_LOOPS = 6;

    /** Functions that can build very large values. */
    private const NOT_ALLOWED = '/\b(zeroblob|randomblob|printf|format|replace|hex|quote|json_\w+|load_extension|pragma_\w+)\s*\(/i';

    /** @return array{columns: list<string>, rows: list<list<mixed>>} */
    public function run(string $sql, array $tables): array
    {
        $sql = rtrim(trim($sql), "; \t\n\r\0\x0B");
        if ($sql === '') {
            throw new SkillSqlError('empty');
        }
        if (strlen($sql) > 8000) {
            throw new SkillSqlError('long');
        }
        if (! preg_match('/^(select|with)\b/i', (string) preg_replace('~^(\s+|--[^\n]*\n|/\*.*?\*/)+~s', '', $sql)) || str_contains($sql, ';')) {
            throw new SkillSqlError('select_only');
        }
        if (preg_match(self::NOT_ALLOWED, $sql, $found)) {
            throw new SkillSqlError('function', $found[1]);
        }

        $pdo = $this->database($tables);
        try {
            $plan = $pdo->query('EXPLAIN QUERY PLAN ' . $sql)->fetchAll(PDO::FETCH_COLUMN, 3);
            $loops = count(preg_grep('/^(SCAN|SEARCH)\b/', $plan));
            if ($loops > self::MAX_LOOPS || preg_grep('/RECURSIVE/', $plan)) {
                throw new SkillSqlError('heavy');
            }

            $statement = $pdo->query($sql);
            $columns = [];
            for ($index = 0; $index < $statement->columnCount(); $index++) {
                $columns[] = (string) ($statement->getColumnMeta($index)['name'] ?? $index + 1);
            }
            $rows = [];
            while (($row = $statement->fetch(PDO::FETCH_NUM)) !== false) {
                if (count($rows) >= self::MAX_ROWS) {
                    throw new SkillSqlError('rows');
                }
                $rows[] = array_map(fn ($value) => is_string($value) ? mb_strimwidth(mb_scrub($value), 0, 500, '…') : $value, $row);
            }
        } catch (\PDOException $e) {
            throw new SkillSqlError('sql', trim((string) preg_replace('/^SQLSTATE\[\w+\]:?\s*(General error:?\s*)?\d*\s*/', '', $e->getMessage())));
        }

        return compact('columns', 'rows');
    }

    /** What differs from the result of the solution; null when it is right. Names of columns do not count. */
    public function difference(array $result, array $tables, string $solution, bool $ordered): ?string
    {
        $expected = $this->run($solution, $tables);
        if (count($result['columns']) !== count($expected['columns'])) {
            return 'columns';
        }
        if (count($result['rows']) !== count($expected['rows'])) {
            return 'rows';
        }
        [$mine, $right] = [self::plain($result['rows']), self::plain($expected['rows'])];
        if ($ordered && $mine === $right) {
            return null;
        }
        sort($mine);
        sort($right);
        if ($mine !== $right) {
            return 'values';
        }

        return $ordered ? 'order' : null;
    }

    private function database(array $tables): PDO
    {
        $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('PRAGMA hard_heap_limit = 33554432');
        foreach ($tables as $table) {
            $columns = array_map(fn ($name, $value) => "\"{$name}\" " . (is_int($value) ? 'INTEGER' : (is_float($value) ? 'REAL' : 'TEXT')), $table['columns'], $table['rows'][0]);
            $pdo->exec("CREATE TABLE \"{$table['name']}\" (" . implode(', ', $columns) . ')');
            $insert = $pdo->prepare("INSERT INTO \"{$table['name']}\" VALUES (" . implode(', ', array_fill(0, count($columns), '?')) . ')');
            foreach ($table['rows'] as $row) {
                $insert->execute($row);
            }
        }
        $pdo->exec('PRAGMA query_only = ON');

        return $pdo;
    }

    /** Rows as text, so 75 and 75.0 are the same. @return list<string> */
    private static function plain(array $rows): array
    {
        return array_map(fn (array $row) => json_encode(array_map(
            fn ($value) => is_numeric($value) ? (string) round((float) $value, 2) : $value,
            $row,
        )), $rows);
    }
}
