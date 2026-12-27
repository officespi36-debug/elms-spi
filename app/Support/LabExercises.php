<?php

namespace App\Support;

/** The exercises of the practice labs (resources/practice-lab/exercises.php). */
class LabExercises
{
    private static ?array $all = null;

    /** @return list<array<string, mixed>> */
    public static function of(string $tool): array
    {
        self::$all ??= require resource_path('practice-lab/exercises.php');

        return array_map(fn (array $row) => [
            'id' => $row['id'],
            'title' => self::text($row['title']),
            'steps' => array_map(fn (array $step) => self::text($step), $row['steps']),
            'set' => $row['set'] ?? null,
        ], self::$all[$tool] ?? []);
    }

    /** @return array{km: string, en: string}|null */
    public static function title(string $tool, ?string $id): ?array
    {
        return $id ? (array_column(self::of($tool), 'title', 'id')[$id] ?? null) : null;
    }

    /** @return array<string, mixed>|null */
    public static function find(string $tool, ?string $id): ?array
    {
        return $id ? (array_column(self::of($tool), null, 'id')[$id] ?? null) : null;
    }

    public static function known(string $tool, ?string $id): ?string
    {
        return self::find($tool, $id) ? $id : null;
    }

    /** @param array{0: string, 1: string} $pair */
    private static function text(array $pair): array
    {
        return ['km' => $pair[0], 'en' => $pair[1]];
    }
}
