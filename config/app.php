<?php
/**
 * Application Configuration
 * ------------------------------------------------------------
 * Central place for app-wide constants. Keep environment-specific
 * values (URLs, paths) here so modules never hardcode them.
 */

declare(strict_types=1);

// ---- Error reporting --------------------------------------------------
// Flip APP_DEBUG to false in production. When false, PHP errors are
// logged but never displayed to the browser.
define('APP_DEBUG', false);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// ---- Paths --------------------------------------------------------------
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/assets/uploads');
define('UPLOAD_PROFILE_PATH', UPLOAD_PATH . '/profiles');
define('UPLOAD_FEE_PATH', UPLOAD_PATH . '/fees');
define('UPLOAD_DOCS_PATH', UPLOAD_PATH . '/documents');

// ---- Base URL -----------------------------------------------------------
// Adjust to match your deployment (e.g. '/sms' if installed in a subfolder).
define('BASE_URL', '/sms');

// ---- App identity ---------------------------------------------------
define('APP_NAME', 'Edu-Management');
define('APP_VERSION', '1.0.0');

// ---- Security -------------------------------------------------------
define('SESSION_LIFETIME_SECONDS', 60 * 60 * 2);   // 2 hours of inactivity
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 10);
define('CSRF_TOKEN_NAME', 'csrf_token');

// ---- File upload limits ----------------------------------------------
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_DOC_TYPES', ['application/pdf', 'image/jpeg', 'image/png']);

// ---- Pagination -------------------------------------------------------
define('DEFAULT_PAGE_SIZE', 10);

// ---- Timezone -----------------------------------------------------------
date_default_timezone_set('Asia/Kolkata');
