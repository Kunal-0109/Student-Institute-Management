<?php
/**
 * change_password_action.php (Shared) — Verifies current password then
 * updates to a new bcrypt hash. Always operates on Auth::id().
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Invalid request method.', 405);
}
Csrf::verifyRequest();

$current = (string) ($_POST['current_password'] ?? '');
$new = (string) ($_POST['new_password'] ?? '');
$confirm = (string) ($_POST['new_password_confirm'] ?? '');

$validator = Validator::make(['current_password' => $current, 'new_password' => $new, 'new_password_confirm' => $confirm])
    ->required('current_password', 'Current password')
    ->required('new_password', 'New password')->strongPassword('new_password')
    ->matches('new_password_confirm', 'new_password', 'Password confirmation');

if ($validator->fails()) {
    Response::error('Please correct the errors below.', 422, $validator->errors());
}

$db = Database::connection();
$stmt = $db->prepare('SELECT password_hash FROM users WHERE id = :id');
$stmt->execute([':id' => Auth::id()]);
$user = $stmt->fetch();

if (!$user || !password_verify($current, $user['password_hash'])) {
    Response::error('Current password is incorrect.', 422, ['current_password' => 'Incorrect password.']);
}

if (password_verify($new, $user['password_hash'])) {
    Response::error('New password must be different from the current password.', 422, ['new_password' => 'Must differ from current password.']);
}

$newHash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
$db->prepare('UPDATE users SET password_hash = :h WHERE id = :id')->execute([':h' => $newHash, ':id' => Auth::id()]);

ActivityLog::record(Auth::id(), 'update', 'security', 'Changed own password');
Response::success('Password updated successfully.');
