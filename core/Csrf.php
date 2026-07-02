<?php
/**
 * CSRF Protection
 * ------------------------------------------------------------
 * Generates a per-session token and validates it using a timing-safe
 * comparison. Use Csrf::field() inside every state-changing <form>,
 * and Csrf::verifyRequest() at the top of every POST/PUT/DELETE handler.
 */

declare(strict_types=1);

final class Csrf
{
    public static function token(): string
    {
        if (!SessionManager::has(CSRF_TOKEN_NAME)) {
            SessionManager::set(CSRF_TOKEN_NAME, bin2hex(random_bytes(32)));
        }
        return SessionManager::get(CSRF_TOKEN_NAME);
    }

    /** Renders a hidden input field to embed in forms. */
    public static function field(): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . $token . '">';
    }

    public static function isValid(?string $submittedToken): bool
    {
        if (!$submittedToken || !SessionManager::has(CSRF_TOKEN_NAME)) {
            return false;
        }
        return hash_equals(SessionManager::get(CSRF_TOKEN_NAME), $submittedToken);
    }

    /**
     * Validates the CSRF token for the current request and halts execution
     * with a 403 JSON response if it's invalid. Call this first thing in
     * any handler that processes POST/PUT/PATCH/DELETE data.
     */
    public static function verifyRequest(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return; // GET requests don't mutate state, so no CSRF check needed
        }

        // Accept token from POST body or from a custom header (for AJAX/JSON requests)
        $token = $_POST[CSRF_TOKEN_NAME]
            ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

        if (!self::isValid($token)) {
            Response::json(['success' => false, 'message' => 'Invalid or expired security token. Please refresh and try again.'], 403);
            exit;
        }
    }
}
