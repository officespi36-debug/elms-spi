<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds a Server-Timing header, shown in the browser's DevTools (Network > Timing), so the time a
 * page spends in PHP and in the database can be read on production:
 *
 *   app      total time in Laravel for this request
 *   db       time in database queries, with the query count
 *   db-first the first query, which also includes opening the database connection
 *   db-error the MySQL error number, when no database connection could be opened
 *
 * Only durations, driver names and that number are sent; no SQL, hosts or data.
 */
class ServerTiming
{
    public function handle(Request $request, Closure $next): Response
    {
        $count = 0;
        $dbMs = 0.0;
        $firstMs = null;

        DB::listen(function (QueryExecuted $query) use (&$count, &$dbMs, &$firstMs) {
            $count++;
            $dbMs += $query->time;
            $firstMs ??= $query->time;
        });

        $response = $next($request);

        $start = defined('LARAVEL_START') ? LARAVEL_START : $request->server('REQUEST_TIME_FLOAT', microtime(true));
        $metrics = [
            sprintf('app;dur=%.1f', (microtime(true) - $start) * 1000),
            sprintf('db;dur=%.1f;desc="%d queries"', $dbMs, $count),
        ];
        if ($firstMs !== null) {
            $metrics[] = sprintf('db-first;dur=%.1f', $firstMs);
        }
        if (isset($response->exception) && preg_match('/SQLSTATE\[\w+\] \[(\d+)\]/', $response->exception->getMessage(), $error)) {
            $metrics[] = sprintf('db-error;desc="%s"', $error[1]);
        }
        $metrics[] = sprintf(
            'stores;desc="db=%s cache=%s session=%s"',
            config('database.default'),
            config('cache.default'),
            config('session.driver'),
        );

        $response->headers->set('Server-Timing', implode(', ', $metrics), false);

        return $response;
    }
}
