<?php
/**
 * Session Handler
 * ------------------------------------------------------------
 * Wraps PHP's native session handling with secure cookie params,
 * session fixation protection (regenerate on login), and an
 * idle-timeout check enforced on every request.
 */

declare(strict_types=1);

final class SessionManager
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        // Harden cookie params BEFORE the session starts.
        session_set_cookie_params([
            'lifetime' => 0,            // expires when browser closes
            'path'     => '/',
            'domain'   => '',
            'secure'   => self::isHttps(),  // only send over HTTPS when available
            'httponly' => true,             // not accessible to JavaScript (XSS mitigation)
            'samesite' => 'Lax',            // CSRF mitigation for top-level navigation
        ]);

        session_name('SMS_SESSID');
        session_start();
        self::$started = true;

        self::regenerateIdPeriodically();
        self::enforceIdleTimeout();
    }

    private static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    /** Regenerate the session ID periodically to reduce fixation/hijack risk. */
    private static function regenerateIdPeriodically(): void
    {
        if (!isset($_SESSION['_last_regen'])) {
            $_SESSION['_last_regen'] = time();
            return;
        }

        if (time() - $_SESSION['_last_regen'] > 300) { // every 5 minutes
            session_regenerate_id(true);
            $_SESSION['_last_regen'] = time();
        }
    }

    /** Log the user out automatically after a period of inactivity. */
    private static function enforceIdleTimeout(): void
    {
        if (isset($_SESSION['user_id'])) {
            $last = $_SESSION['_last_activity'] ?? time();
            if (time() - $last > SESSION_LIFETIME_SECONDS) {
                self::destroy();
                return;
            }
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Fully destroy the session (used for logout). */
    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    /** Regenerate session ID immediately - call right after successful login. */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
        $_SESSION['_last_regen'] = time();
    }
}
