<?php

namespace App\Services;

use InvalidArgumentException;
use PDO;
use RuntimeException;

/** Runs student SQL against an exercise-owned SQLite database held only in memory. */
class SkillSqlRunner
{
    public function run(string $sql, array $configuration): array
    {
        if (!extension_loaded('pdo_sqlite')) {
            throw new RuntimeException('SQL practice is unavailable because the SQLite driver is not installed.');
        }

        $sql = trim($sql);
        if ($sql === '' || strlen($sql) > 8000) {
            throw new InvalidArgumentException('Enter a SQL query under 8,000 characters.');
        }
        $sql = rtrim($sql, "; \t\n\r\0\x0B");
        if (str_contains($sql, ';') || !preg_match('/^(select|with)\b/i', $sql)) {
            throw new InvalidArgumentException('Only one read-only SELECT query is allowed.');
        }

        $tables = $configuration['tables'] ?? null;
        if (!is_array($tables) || $tables === []) {
            throw new InvalidArgumentException('This exercise has no SQL practice dataset.');
        }

        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 2,
        ]);

        foreach ($tables as $table) {
            $tableName = $this->identifier($table['name'] ?? null);
            $columns = $table['columns'] ?? null;
            if (!is_array($columns) || $columns === []) {
                throw new InvalidArgumentException('SQL practice table columns are not configured.');
            }

            $definitions = [];
            $columnNames = [];
            foreach ($columns as $column) {
                $columnName = $this->identifier($column['name'] ?? null);
                $type = strtoupper((string) ($column['type'] ?? 'TEXT'));
                if (!in_array($type, ['INTEGER', 'REAL', 'NUMERIC', 'TEXT'], true)) {
                    throw new InvalidArgumentException('SQL practice contains an unsupported column type.');
                }
                $definitions[] = $this->quote($columnName) . ' ' . $type;
                $columnNames[] = $columnName;
            }

            $pdo->exec('CREATE TABLE ' . $this->quote($tableName) . ' (' . implode(', ', $definitions) . ')');
            $rows = $table['rows'] ?? [];
            if (!is_array($rows)) {
                throw new InvalidArgumentException('SQL practice table rows are not configured.');
            }

            if ($rows !== []) {
                $insert = $pdo->prepare(
                    'INSERT INTO ' . $this->quote($tableName)
                    . ' (' . implode(', ', array_map($this->quote(...), $columnNames)) . ')'
                    . ' VALUES (' . implode(', ', array_fill(0, count($columnNames), '?')) . ')'
                );
                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        throw new InvalidArgumentException('SQL practice contains an invalid fixture row.');
                    }
                    $insert->execute(array_map(fn (string $column) => $row[$column] ?? null, $columnNames));
                }
            }
        }

        $pdo->exec('PRAGMA query_only = ON');
        $statement = $pdo->query($sql);
        $columnCount = $statement->columnCount();
        $columns = [];
        for ($index = 0; $index < $columnCount; $index++) {
            $meta = $statement->getColumnMeta($index);
            $columns[] = (string) ($meta['name'] ?? $index);
        }

        $rows = [];
        while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (count($rows) >= 100) {
                throw new InvalidArgumentException('The query returned too many rows. Limit the result to 100 rows.');
            }
            foreach ($row as $value) {
                if (is_string($value) && strlen($value) > 2000) {
                    throw new InvalidArgumentException('A result value is too large to display.');
                }
            }
            $rows[] = $row;
        }

        $expectedColumns = array_map('strtolower', $configuration['expected_columns'] ?? []);
        $expectedRows = $configuration['expected_rows'] ?? null;
        $passed = is_array($expectedRows)
            && $expectedColumns === array_map('strtolower', $columns)
            && $this->canonicalRows($expectedRows) === $this->canonicalRows($rows);

        return [
            'columns' => $columns,
            'rows' => $rows,
            'passed' => $passed,
            'message' => $passed ? 'Query result matches the expected output.' : 'Query ran, but the result does not match the expected output.',
        ];
    }

    private function identifier(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value)) {
            throw new InvalidArgumentException('SQL practice contains an invalid dataset identifier.');
        }

        return $value;
    }

    private function quote(string $identifier): string
    {
        return '"' . str_replace('"', '""', $identifier) . '"';
    }

    private function canonicalRows(array $rows): array
    {
        $normalized = array_map(function ($row) {
            if (!is_array($row)) {
                return [];
            }
            ksort($row);
            return $row;
        }, $rows);
        usort($normalized, fn (array $left, array $right) => json_encode($left) <=> json_encode($right));

        return $normalized;
    }
}
