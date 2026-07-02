<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Invalid request method.', 405);
}
Csrf::verifyRequest();

$token = (string) ($_POST['token'] ?? '');
$userId = (int) ($_POST['user_id'] ?? 0);
$password = (string) ($_POST['password'] ?? '');
$confirm = (string) ($_POST['password_confirm'] ?? '');

$validator = Validator::make(['password' => $password, 'password_confirm' => $confirm])
    ->required('password', 'Password')
    ->strongPassword('password')
    ->matches('password_confirm', 'password', 'Password confirmation');

if ($validator->fails()) {
    Response::error($validator->firstError() ?? 'Invalid input.', 422, $validator->errors());
}

if ($token === '' || $userId <= 0) {
    Response::error('Invalid reset request.', 400);
}

$db = Database::connection();
$tokenHash = hash('sha256', $token);

$stmt = $db->prepare('SELECT id FROM users WHERE id = :id AND password_reset_token = :t AND password_reset_expires > NOW() LIMIT 1');
$stmt->execute([':id' => $userId, ':t' => $tokenHash]);

if (!$stmt->fetch()) {
    Response::error('This reset link is invalid or has expired. Please request a new one.', 400);
}

$newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

$db->prepare(
    'UPDATE users SET password_hash = :h, password_reset_token = NULL, password_reset_expires = NULL,
     failed_login_attempts = 0, locked_until = NULL WHERE id = :id'
)->execute([':h' => $newHash, ':id' => $userId]);

ActivityLog::record($userId, 'password_reset_completed', 'auth', 'Password successfully reset');

Response::success('Your password has been reset successfully. You can now log in.');
