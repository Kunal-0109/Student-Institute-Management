<?php
/**
 * Response Helper
 * ------------------------------------------------------------
 * Standardizes JSON API responses so every AJAX endpoint returns the
 * same { success, message, data } shape, which keeps front-end JS simple.
 */

declare(strict_types=1);

final class Response
{
    public static function json(array $payload, int $statusCode = 200): never
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            // Defensive headers - even though these endpoints aren't pages,
            // sending them costs nothing and blocks MIME-sniffing attacks.
            header('X-Content-Type-Options: nosniff');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function success(string $message = 'Success', array $data = [], int $statusCode = 200): never
    {
        self::json(['success' => true, 'message' => $message, 'data' => $data], $statusCode);
    }

    public static function error(string $message = 'An error occurred', int $statusCode = 400, array $errors = []): never
    {
        self::json(['success' => false, 'message' => $message, 'errors' => $errors], $statusCode);
    }

    /** Redirect a normal (non-AJAX) request. */
    public static function redirect(string $path): never
    {
        header('Location: ' . BASE_URL . $path);
        exit;
    }
}
