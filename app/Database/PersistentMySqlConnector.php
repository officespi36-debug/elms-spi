<?php

namespace App\Database;

use App\Support\DatabaseHandover;
use Illuminate\Database\Connectors\MySqlConnector;
use PDO;
use PDOException;

/**
 * MySQL connector for persistent connections (config/database.php, DB_PERSISTENT).
 *
 * Laravel normally sends "SET NAMES ..., SESSION sql_mode=..." after every connect. With a
 * persistent connection that statement is repeated on every request although the session
 * already has those settings, and each repeat costs a network round-trip to the database
 * (about 140 ms on production). Sending it as MYSQL_ATTR_INIT_COMMAND instead lets MySQL run it
 * once, when the physical connection is opened; reused connections keep the settings.
 *
 * Non-persistent connections use Laravel's normal behaviour.
 */
class PersistentMySqlConnector extends MySqlConnector
{
    /**
     * sql_mode Laravel uses for strict mode on MySQL 8.0.11+ and MariaDB. It is also valid on
     * MySQL 5.7, so it does not depend on the server version (which is unknown before connecting).
     */
    private const STRICT_MODE = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

    /** How long a page waits for a free connection before it fails. */
    private const FULL_WAIT_SECONDS = 15;

    private bool $wait = true;

    public function connect(array $config)
    {
        // A new server is taking over: hold no connection between requests. If none is free, go on
        // below: this worker may still have its persistent one.
        if (! empty($config['options'][PDO::ATTR_PERSISTENT]) && DatabaseHandover::isActive()) {
            $once = $config;
            $once['options'][PDO::ATTR_PERSISTENT] = false;
            $this->wait = false;
            try {
                return parent::connect($once);
            } catch (PDOException $e) {
                if (! $this->isFull($e)) {
                    throw $e;
                }
            } finally {
                $this->wait = true;
            }
        }

        if (empty($config['options'][PDO::ATTR_PERSISTENT]) || isset($config['isolation_level'])) {
            return parent::connect($config);
        }

        $init = $this->sessionStatement($config);
        if ($init !== null) {
            $config['options'][PDO::MYSQL_ATTR_INIT_COMMAND] = $init;
        }

        $connection = $this->createConnection($this->getDsn($config), $config, $this->getOptions($config));

        if (! empty($config['database']) && ($config['use_db_after_connecting'] ?? true)) {
            $connection->exec("use `{$config['database']}`;");
        }

        return $connection;
    }

    /**
     * While the database has no connection free (two servers during a deploy), wait for one
     * instead of failing the page.
     */
    public function createConnection($dsn, array $config, array $options)
    {
        $deadline = microtime(true) + self::FULL_WAIT_SECONDS;

        while (true) {
            try {
                return parent::createConnection($dsn, $config, $options);
            } catch (PDOException $e) {
                if (! $this->wait || ! $this->isFull($e) || microtime(true) >= $deadline) {
                    throw $e;
                }
                usleep(random_int(300_000, 700_000));
            }
        }
    }

    /** 1040: server full. 1203 and 1226: this user's limit (1226 also covers hourly limits, where waiting is no use). */
    private function isFull(PDOException $e): bool
    {
        return preg_match('/\[(1040|1203)\]|\[1226\].*max_user_connections/s', $e->getMessage()) === 1;
    }

    /**
     * The same SET statement Laravel's configureConnection() builds, without needing the server.
     */
    private function sessionStatement(array $config): ?string
    {
        $statements = [];

        if (isset($config['charset'])) {
            $statements[] = isset($config['collation'])
                ? sprintf("NAMES '%s' COLLATE '%s'", $config['charset'], $config['collation'])
                : sprintf("NAMES '%s'", $config['charset']);
        }

        if (isset($config['timezone'])) {
            $statements[] = sprintf("time_zone='%s'", $config['timezone']);
        }

        if (isset($config['modes'])) {
            $statements[] = sprintf("SESSION sql_mode='%s'", implode(',', $config['modes']));
        } elseif (isset($config['strict'])) {
            $statements[] = sprintf("SESSION sql_mode='%s'", $config['strict'] ? self::STRICT_MODE : 'NO_ENGINE_SUBSTITUTION');
        }

        return $statements === [] ? null : 'SET ' . implode(', ', $statements);
    }
}
