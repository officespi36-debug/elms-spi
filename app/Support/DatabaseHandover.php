<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDO;

/**
 * Deploys: Render runs the old and the new server side by side for a minute or more. The old one
 * keeps its persistent connections open all that time, and when the database allows no more
 * connections the new one answers every page with a 500.
 *
 * So a starting server asks the running one, through the public address, to let go of them
 * (php artisan db:handover, called by .docker/entrypoint.sh). The running server leaves a marker
 * file, and while it is fresh PersistentMySqlConnector opens connections for one request only.
 * Then it closes the idle connections in the database itself: PHP has no way to close a persistent
 * connection held by another worker, and restarting the workers did not release them on Render.
 */
final class DatabaseHandover
{
    // Not the first version's "db-handover": servers with that version fail when they are asked.
    public const PATH = 'api/system/db-release';

    private const MAX_AGE_SECONDS = 120;

    /** If this server is still here by then, the deploy failed: go back to persistent connections. */
    private const MARKER_SECONDS = 600;

    /** A connection silent for this long is between two pages, not in the middle of one. */
    private const IDLE_SECONDS = 2;

    public static function markerPath(): string
    {
        return storage_path('framework/db-handover');
    }

    public static function isActive(): bool
    {
        $time = @filemtime(self::markerPath());

        return $time !== false && time() - $time < self::MARKER_SECONDS;
    }

    /** Both servers have the same APP_KEY, so only a server of this application can sign. */
    public static function sign(int $time): string
    {
        return hash_hmac('sha256', "db-release|{$time}", (string) config('app.key'));
    }

    public static function isValid(int $time, string $signature): bool
    {
        return (string) config('app.key') !== ''
            && abs(time() - $time) <= self::MAX_AGE_SECONDS
            && hash_equals(self::sign($time), $signature);
    }

    /**
     * Let go of this server's database connections.
     *
     * @return array{closed: int, left: int} connections closed, and those still open (busy pages)
     */
    public static function release(): array
    {
        // Connect before leaving the marker, so this uses the worker's own open connection.
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        touch(self::markerPath());

        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            return ['closed' => 0, 'left' => 0];
        }

        // The second round takes the connections of pages that were running during the first.
        [$first] = self::closeIdle($pdo);
        sleep(self::IDLE_SECONDS + 1);
        [$second, $left] = self::closeIdle($pdo);

        // Last, the one used here.
        try {
            $pdo->exec('KILL ' . (int) $pdo->query('SELECT CONNECTION_ID()')->fetchColumn());
        } catch (\Throwable) {
            // Expected: the database ends the connection instead of answering.
        }
        DB::purge();

        return ['closed' => $first + $second + 1, 'left' => $left];
    }

    /** @return array{int, int} closed, left open */
    private static function closeIdle(PDO $pdo): array
    {
        $me = $pdo->query("SELECT CONNECTION_ID() AS id, SUBSTRING_INDEX(USER(), '@', 1) AS user, DATABASE() AS db")->fetch(PDO::FETCH_ASSOC);
        $closed = $left = 0;

        foreach ($pdo->query('SHOW PROCESSLIST')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ($row['User'] !== $me['user'] || $row['db'] !== $me['db'] || (int) $row['Id'] === (int) $me['id']) {
                continue;
            }
            if ($row['Command'] !== 'Sleep' || (int) $row['Time'] < self::IDLE_SECONDS) {
                $left++;

                continue;
            }
            try {
                $pdo->exec('KILL ' . (int) $row['Id']);
                $closed++;
            } catch (\Throwable $e) {
                $left++;
                Log::warning('Database handover: could not close a connection: ' . $e->getMessage());
            }
        }

        return [$closed, $left];
    }
}
