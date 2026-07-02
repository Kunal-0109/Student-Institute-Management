<?php
/**
 * Flash
 * ------------------------------------------------------------
 * One-time "flash" messages stored in session, surfaced as a toast
 * on the next page load (useful after a redirect, e.g. POST -> redirect -> GET).
 */

declare(strict_types=1);

final class Flash
{
    public static function set(string $type, string $message): void
    {
        SessionManager::set('_flash', ['type' => $type, 'message' => $message]);
    }

    public static function success(string $message): void { self::set('success', $message); }
    public static function error(string $message): void { self::set('error', $message); }
    public static function warning(string $message): void { self::set('warning', $message); }

    /** Renders the flash message (if any) as a hidden data element that app.js converts into a toast, then clears it. */
    public static function render(): string
    {
        $flash = SessionManager::get('_flash');
        if (!$flash) {
            return '';
        }
        SessionManager::remove('_flash');
        $type = Validator::escape($flash['type']);
        $msg = Validator::escape($flash['message']);
        return "<div data-flash=\"{$msg}\" data-flash-type=\"{$type}\" style=\"display:none;\"></div>";
    }
}
