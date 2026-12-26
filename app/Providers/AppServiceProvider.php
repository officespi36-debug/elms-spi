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

        // Remember reads of the shared catalogue (courses, lessons, majors, ...) until someone changes
        // it. Console commands use it too, because their writes must reach the web requests.
        \Illuminate\Database\Connection::resolverFor('mysql', fn (...$arguments) => new \App\Database\CachedMySqlConnection(...$arguments));

        // Web requests: remember Schema::hasTable()/hasColumn() checks that found the table, so
        // each guard does not cost a database round-trip (see App\Database\CachedSchemaBuilder).
        // Console commands (migrations) always ask the database.
        $this->app->bind('db.schema', function ($app) {
            $connection = $app['db']->connection();

            if ($app->runningInConsole() || get_class($connection->getSchemaBuilder()) !== \Illuminate\Database\Schema\MySqlBuilder::class) {
                return $connection->getSchemaBuilder();
            }

            return new \App\Database\CachedSchemaBuilder($connection);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // A migration may create or drop tables: start a new set of remembered schema checks.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Database\Events\MigrationsEnded::class, function () {
            try {
                \Illuminate\Support\Facades\Cache::forever(\App\Database\CachedSchemaBuilder::VERSION_KEY, now()->format('YmdHisu'));
            } catch (\Throwable $e) {
                // The cache may not be usable yet (e.g. a cache table being migrated).
            }
        });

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
