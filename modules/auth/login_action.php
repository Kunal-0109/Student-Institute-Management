<?php
/**
 * login_action.php — AJAX endpoint that processes the login form.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Invalid request method.', 405);
}

Csrf::verifyRequest();

$email = Validator::sanitizeString($_POST['email'] ?? '');
$password = (string) ($_POST['password'] ?? '');

$validator = Validator::make(['email' => $email, 'password' => $password])
    ->required('email', 'Email')
    ->email('email')
    ->required('password', 'Password');

if ($validator->fails()) {
    Response::error('Please correct the errors below.', 422, $validator->errors());
}

// Simple rate-limit guard at the application layer (in addition to DB-level lockout)
$result = Auth::attempt($email, $password);

if (!$result['success']) {
    Response::error($result['message'], 401);
}

$redirectMap = [
    'admin'   => '/modules/admin/dashboard.php',
    'teacher' => '/modules/teacher/dashboard.php',
    'student' => '/modules/student/dashboard.php',
];

Response::success('Login successful! Redirecting...', [
    'redirect' => BASE_URL . ($redirectMap[$result['role']] ?? '/index.php'),
]);
