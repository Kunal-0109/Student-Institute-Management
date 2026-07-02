<?php
/**
 * login.php — Login page (GET shows form, POST is handled by login_action.php via AJAX).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';

// Already logged in? Send them to their dashboard instead of showing login again.
if (Auth::check()) {
    Response::redirect('/index.php');
}

$pageTitle = 'Login';
$expired = isset($_GET['expired']);
?>
<?php require __DIR__ . '/../../includes/head.php'; ?>
<body>
<div class="auth-shell">
  <div class="auth-card">
    <div class="logo-badge">🎓</div>
    <h2><?= Validator::escape(APP_NAME) ?></h2>
    <p class="subtitle">Sign in to access your dashboard</p>

    <?php if ($expired): ?>
      <div class="toast-item toast-warning" style="position:static;margin-bottom:1rem;border-radius:8px;">
        <span class="toast-icon">⚠️</span>
        <span class="toast-msg">Your session expired. Please log in again.</span>
      </div>
    <?php endif; ?>

    <form id="loginForm" novalidate>
      <?= Csrf::field() ?>
      <div class="form-group">
        <label class="form-label">Email Address <span class="req">*</span></label>
        <input type="email" name="email" class="form-control" placeholder="you@example.com" required autocomplete="username">
        <div class="form-error"></div>
      </div>
      <div class="form-group">
        <label class="form-label">Password <span class="req">*</span></label>
        <input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
        <div class="form-error"></div>
      </div>
      <button type="submit" class="btn btn-primary btn-block" id="loginBtn">
        <span class="btn-text">Sign In</span>
      </button>
    </form>

    <!-- <div class="demo-creds">
      <strong>Demo credentials</strong> (password for all: <code>Password@123</code>)<br>
      Admin: admin@sms.test<br>
      Teacher: ramesh.kumar@sms.test<br>
      Student: aarav.mehta@sms.test
    </div> -->
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<script>
document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  const btn = document.getElementById('loginBtn');
  document.querySelectorAll('.form-error').forEach(el => el.style.display = 'none');
  document.querySelectorAll('.form-control').forEach(el => el.classList.remove('is-invalid'));

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Signing in...';

  const formData = new FormData(form);
  const res = await Http.post('<?= BASE_URL ?>/modules/auth/login_action.php', formData, true);

  if (res.success) {
    Toast.success(res.message || 'Login successful!');
    setTimeout(() => { window.location.href = res.data?.redirect || '<?= BASE_URL ?>/index.php'; }, 500);
  } else {
    Toast.error(res.message || 'Login failed.');
    if (res.errors) {
      Object.entries(res.errors).forEach(([field, msg]) => {
        const input = form.querySelector(`[name="${field}"]`);
        if (input) {
          input.classList.add('is-invalid');
          const errEl = input.parentElement.querySelector('.form-error');
          if (errEl) { errEl.textContent = msg; errEl.style.display = 'block'; }
        }
      });
    }
    btn.disabled = false;
    btn.innerHTML = '<span class="btn-text">Sign In</span>';
  }
});
</script>
</body>
</html>
