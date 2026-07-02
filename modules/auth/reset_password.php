<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';

$token = $_GET['token'] ?? '';
$userId = (int) ($_GET['id'] ?? 0);
$pageTitle = 'Reset Password';

$validToken = false;
if ($token !== '' && $userId > 0) {
    $tokenHash = hash('sha256', $token);
    $stmt = Database::connection()->prepare(
        'SELECT id FROM users WHERE id = :id AND password_reset_token = :t AND password_reset_expires > NOW() LIMIT 1'
    );
    $stmt->execute([':id' => $userId, ':t' => $tokenHash]);
    $validToken = (bool) $stmt->fetch();
}
?>
<?php require __DIR__ . '/../../includes/head.php'; ?>
<body>
<div class="auth-shell">
  <div class="auth-card">
    <div class="logo-badge">🔒</div>
    <h2>Reset Password</h2>

    <?php if (!$validToken): ?>
      <p class="subtitle">This password reset link is invalid or has expired.</p>
      <a href="<?= BASE_URL ?>/modules/auth/forgot_password.php" class="btn btn-primary btn-block">Request a New Link</a>
    <?php else: ?>
      <p class="subtitle">Choose a new password for your account</p>
      <form id="resetForm">
        <?= Csrf::field() ?>
        <input type="hidden" name="token" value="<?= Validator::escape($token) ?>">
        <input type="hidden" name="user_id" value="<?= (int) $userId ?>">
        <div class="form-group">
          <label class="form-label">New Password <span class="req">*</span></label>
          <input type="password" name="password" class="form-control" required autocomplete="new-password">
          <div class="form-hint">At least 8 characters, including a letter and a number.</div>
          <div class="form-error"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password <span class="req">*</span></label>
          <input type="password" name="password_confirm" class="form-control" required autocomplete="new-password">
          <div class="form-error"></div>
        </div>
        <button type="submit" class="btn btn-primary btn-block" id="resetBtn">Reset Password</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<script>
document.getElementById('resetForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('resetBtn');
  btn.disabled = true; btn.textContent = 'Resetting...';
  const res = await Http.post('<?= BASE_URL ?>/modules/auth/reset_password_action.php', new FormData(e.target), true);
  if (res.success) {
    Toast.success(res.message);
    setTimeout(() => window.location.href = '<?= BASE_URL ?>/modules/auth/login.php', 1200);
  } else {
    Toast.error(res.message);
    btn.disabled = false; btn.textContent = 'Reset Password';
  }
});
</script>
</body>
</html>
