<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Persistent MySQL connections: send the session SET once per physical connection
        // instead of on every request (see App\Database\PersistentMySqlConnector).
        $this->app->bind('db.connector.mysql', \App\Database\PersistentMySqlConnector::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Database sessions without the extra SELECT before INSERT and the DELETE of a
        // never-stored id after login/logout (see App\Session\FastDatabaseSessionHandler).
        \Illuminate\Support\Facades\Session::extend('database', fn ($app) => new \App\Session\FastDatabaseSessionHandler(
            $app['db']->connection($app['config']->get('session.connection')),
            $app['config']->get('session.table'),
            $app['config']->get('session.lifetime'),
            $app,
        ));

        $isLocalHost = isset($_SERVER['HTTP_HOST']) && (
            str_starts_with($_SERVER['HTTP_HOST'], 'localhost') ||
            str_starts_with($_SERVER['HTTP_HOST'], '127.0.0.1')
        );

        if (!$isLocalHost && !app()->environment('local', 'testing')) {
            if (
                app()->environment('production') ||
                (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
                (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ||
                (isset($_SERVER['SERVER_NAME']) && str_contains($_SERVER['SERVER_NAME'], 'spilms.tech')) ||
                (isset($_SERVER['HTTP_HOST']) && str_contains($_SERVER['HTTP_HOST'], 'spilms.tech'))
            ) {
                URL::forceScheme('https');
            }
        }
    }
}
