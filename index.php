<?php
/**
 * index.php — Application entry point.
 * Redirects authenticated users to their role-specific dashboard,
 * and unauthenticated users to the login page.
 */
declare(strict_types=1);
require_once __DIR__ . '/core/bootstrap.php';

if (!Auth::check()) {
    Response::redirect('/modules/auth/login.php');
}

$redirectMap = [
    'admin'   => '/modules/admin/dashboard.php',
    'teacher' => '/modules/teacher/dashboard.php',
    'student' => '/modules/student/dashboard.php',
];

Response::redirect($redirectMap[Auth::role()] ?? '/modules/auth/login.php');
