<?php
/**
 * forgot_password_action.php
 * ------------------------------------------------------------
 * Generates a one-time, time-limited reset token. In production this
 * should be emailed via a transactional mail service (PHPMailer/SMTP).
 * Here we generate and store the token; sending is stubbed with a
 * clear TODO since SMTP credentials are environment-specific.
 *
 * SECURITY: Always return the same generic response whether or not the
 * email exists, to prevent attackers from enumerating valid accounts.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Invalid request method.', 405);
}
Csrf::verifyRequest();

$email = Validator::sanitizeString($_POST['email'] ?? '');
$genericMessage = 'If an account with that email exists, a password reset link has been sent.';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    // Still generic - don't reveal validation specifics that aid enumeration
    Response::success($genericMessage);
}

$db = Database::connection();
$stmt = $db->prepare('SELECT id FROM users WHERE email = :email AND status = "active" LIMIT 1');
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

if ($user) {
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token); // store only the hash, never the raw token
    $expires = (new DateTime())->modify('+1 hour')->format('Y-m-d H:i:s');

    $db->prepare('UPDATE users SET password_reset_token = :t, password_reset_expires = :e WHERE id = :id')
       ->execute([':t' => $tokenHash, ':e' => $expires, ':id' => $user['id']]);

    $resetLink = BASE_URL . '/modules/auth/reset_password.php?token=' . $token . '&id=' . $user['id'];

    // TODO: integrate a real mailer (PHPMailer, Symfony Mailer, or an API like SendGrid/SES).
    mail($email, 'Password Reset', "Reset your password: {$resetLink}");
    error_log("[PASSWORD RESET LINK - DEV ONLY] {$resetLink}");

    ActivityLog::record((int) $user['id'], 'password_reset_requested', 'auth', 'Password reset token generated');
}

Response::success($genericMessage);
