<?php

declare(strict_types=1);

namespace Rent;

use PDO;

/**
 * PDO connection. Default: SQLite file in storage/ (zero setup on shared hosting).
 * MySQL/MariaDB: DB_DSN="mysql:host=localhost;dbname=rent;charset=utf8mb4" + DB_USER/DB_PASS.
 */
final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $dsn = Config::get('DB_DSN', 'sqlite:'.APP_ROOT.'/storage/database.sqlite');
            self::$pdo = new PDO($dsn, Config::get('DB_USER') ?: null, Config::get('DB_PASS') ?: null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            if (self::driver() === 'sqlite') {
                self::$pdo->exec('PRAGMA foreign_keys = ON');
                self::$pdo->exec('PRAGMA busy_timeout = 5000');
                self::$pdo->exec('PRAGMA journal_mode = WAL');
            }
            // Self-installing schema: creates/upgrades tables on first use (idempotent, see database/migrations.php).
            Migrator::run();
        }

        return self::$pdo;
    }

    /** For tests: inject a connection. */
    public static function set(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    public static function driver(): string
    {
        return (string)self::pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
