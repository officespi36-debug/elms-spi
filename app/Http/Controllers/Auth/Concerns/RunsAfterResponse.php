<?php

namespace App\Http\Controllers\Auth\Concerns;

use Illuminate\Support\Facades\Log;

/**
 * Lets login controllers run slow side work (auth logs, Telegram and e-mail
 * alerts, JWT sessions) after the response has been sent to the browser.
 * php-fpm sends the response first (fastcgi_finish_request), then runs
 * these callbacks, so the user does not wait for them.
 */
trait RunsAfterResponse
{
    /**
     * Run $work after the response has been sent to the browser. Errors are logged, never shown.
     */
    protected function afterResponse(callable $work): void
    {
        app()->terminating(function () use ($work) {
            try {
                $work();
            } catch (\Throwable $e) {
                try {
                    Log::warning('Login after-response task failed: ' . $e->getMessage());
                } catch (\Throwable $ignore) {}
            }
        });
    }
}
