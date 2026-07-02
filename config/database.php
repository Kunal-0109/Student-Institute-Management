<?php
/**
 * Database Configuration
 * ------------------------------------------------------------
 * Provides a singleton PDO connection using prepared-statement-safe
 * defaults (emulated prepares OFF, exceptions ON, fetch assoc by default).
 *
 * IMPORTANT: In production, move these credentials to environment
 * variables (e.g. via a .env file loaded with vlucas/phpdotenv, or
 * server-level env vars) instead of hardcoding them here.
 */

declare(strict_types=1);

final class Database
{
    private static ?PDO $instance = null;

    // ---- Connection settings -------------------------------------------
    // Override these via environment variables when deploying.
    private const DB_HOST    = 'localhost';
    private const DB_NAME    = 'student_management_system';
    private const DB_USER    = 'root';      // dedicated least-privilege DB user
    private const DB_PASS    = '';
    private const DB_CHARSET = 'utf8mb4';

    private function __construct()
    {
        // Prevent direct instantiation - use Database::connection()
    }

    public static function connection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                self::envOr('DB_HOST', self::DB_HOST),
                self::envOr('DB_NAME', self::DB_NAME),
                self::DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw on errors
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // arrays by default
                PDO::ATTR_EMULATE_PREPARES   => false,                  // use REAL prepared statements
                PDO::ATTR_STRINGIFY_FETCHES  => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET sql_mode='STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'",
            ];

            try {
                self::$instance = new PDO(
                    $dsn,
                    self::envOr('DB_USER', self::DB_USER),
                    self::envOr('DB_PASS', self::DB_PASS),
                    $options
                );
            } catch (PDOException $e) {
                // Never leak DB credentials/errors to the browser in production.
                error_log('[DB CONNECTION ERROR] ' . $e->getMessage());
                http_response_code(500);
                die('A database connection error occurred. Please try again later.');
            }
        }

        return self::$instance;
    }

    /** Read from environment with fallback to the hardcoded default. */
    private static function envOr(string $key, string $default): string
    {
        $val = getenv($key);
        return ($val !== false && $val !== '') ? $val : $default;
    }

    // Disallow cloning/unserializing the singleton
    private function __clone() {}
    public function __wakeup()
    {
        throw new \Exception('Cannot unserialize a singleton.');
    }
}
