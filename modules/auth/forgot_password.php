<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';

if (Auth::check()) {
    Response::redirect('/index.php');
}
$pageTitle = 'Forgot Password';
?>
<?php require __DIR__ . '/../../includes/head.php'; ?>
<body>
<div class="auth-shell">
  <div class="auth-card">
    <div class="logo-badge">🔑</div>
    <h2>Forgot Password</h2>
    <p class="subtitle">Enter your email and we'll send you a reset link</p>

    <form id="forgotForm">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label class="form-label">Email Address <span class="req">*</span></label>
        <input type="email" name="email" class="form-control" required>
        <div class="form-error"></div>
      </div>
      <button type="submit" class="btn btn-primary btn-block" id="forgotBtn">Send Reset Link</button>
    </form>
    <p class="auth-footer-note"><a href="<?= BASE_URL ?>/modules/auth/login.php">&larr; Back to login</a></p>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<script>
document.getElementById('forgotForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('forgotBtn');
  btn.disabled = true; btn.textContent = 'Sending...';
  const res = await Http.post('<?= BASE_URL ?>/modules/auth/forgot_password_action.php', new FormData(e.target), true);
  // Always show a generic success-style message (prevents email enumeration)
  Toast.success(res.message || 'If that email exists, a reset link has been sent.');
  btn.disabled = false; btn.textContent = 'Send Reset Link';
  e.target.reset();
});
</script>
</body>
</html>
