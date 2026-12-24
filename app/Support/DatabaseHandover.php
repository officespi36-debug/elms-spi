<?php

namespace App\Support;

/**
 * Deploys: Render runs the old and the new server side by side for about a minute. The old one kept
 * its persistent connections open all that time, and when the database allows no more connections
 * the new one answers every page with a 500.
 *
 * So a starting server asks the running one, through the public address, to let go of them
 * (php artisan db:handover, called by .docker/entrypoint.sh). The running server leaves a marker
 * file. While it exists, PersistentMySqlConnector opens connections for one request only, and
 * entrypoint.sh restarts the PHP workers so the open ones close. entrypoint.sh removes the marker
 * after 10 minutes, in case the deploy failed and the old server stays.
 */
final class DatabaseHandover
{
    public const PATH = 'api/system/db-handover';

    private const MAX_AGE_SECONDS = 120;

    public static function markerPath(): string
    {
        return storage_path('framework/db-handover');
    }

    public static function isActive(): bool
    {
        return file_exists(self::markerPath());
    }

    /** Both servers have the same APP_KEY, so only a server of this application can sign. */
    public static function sign(int $time): string
    {
        return hash_hmac('sha256', "db-handover|{$time}", (string) config('app.key'));
    }

    public static function isValid(int $time, string $signature): bool
    {
        return (string) config('app.key') !== ''
            && abs(time() - $time) <= self::MAX_AGE_SECONDS
            && hash_equals(self::sign($time), $signature);
    }
}
