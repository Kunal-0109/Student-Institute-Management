<?php
/**
 * bootstrap.php
 * ------------------------------------------------------------
 * Single entry point included by every page/module. Responsible for:
 *  - loading configuration
 *  - autoloading core classes
 *  - starting the secure session
 *  - sending baseline security headers
 *
 * Usage: require_once __DIR__ . '/../../core/bootstrap.php';
 * (path depends on the including file's depth - see modules for examples)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// ---- Simple PSR-4-ish autoloader for /core classes ---------------------
spl_autoload_register(function (string $class): void {
    $coreFile = __DIR__ . '/' . $class . '.php';
    if (is_file($coreFile)) {
        require_once $coreFile;
    }
});

require_once __DIR__ . '/SessionManager.php';
require_once __DIR__ . '/Response.php';
require_once __DIR__ . '/Csrf.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/ActivityLog.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/FileUploader.php';
require_once __DIR__ . '/Paginator.php';

// ---- Security headers (sent on every request) --------------------------
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-XSS-Protection: 0'); // modern browsers rely on CSP, not this legacy header
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; font-src 'self' data:;");
    // Uncomment once serving exclusively over HTTPS:
    // header('Strict-Transport-Security: max-age=63072000; includeSubDomains; preload');
}

SessionManager::start();
