<?php
/**
 * change_password.php (Shared) — Let the logged-in user change their own password.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireLogin();

$pageTitle = 'Change Password';
$activePage = '';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Change Password</h2><div class="breadcrumb">Account / Change Password</div></div>
</div>

<div class="card" style="max-width:480px;">
  <div class="card-body">
    <form id="passwordForm">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label class="form-label">Current Password <span class="req">*</span></label>
        <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
        <div class="form-error"></div>
      </div>
      <div class="form-group">
        <label class="form-label">New Password <span class="req">*</span></label>
        <input type="password" name="new_password" class="form-control" required minlength="8" autocomplete="new-password">
        <div class="form-hint">At least 8 characters with a letter and a number.</div>
        <div class="form-error"></div>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm New Password <span class="req">*</span></label>
        <input type="password" name="new_password_confirm" class="form-control" required autocomplete="new-password">
        <div class="form-error"></div>
      </div>
      <button type="submit" class="btn btn-primary btn-block" id="pwSaveBtn">Update Password</button>
    </form>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
document.getElementById('passwordForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  document.querySelectorAll('#passwordForm .form-error').forEach(el => el.style.display = 'none');
  document.querySelectorAll('#passwordForm .form-control').forEach(el => el.classList.remove('is-invalid'));
  const btn = document.getElementById('pwSaveBtn');
  btn.disabled = true;
  const res = await Http.post('change_password_action.php', new FormData(e.target), true);
  if (res.success) {
    Toast.success(res.message);
    e.target.reset();
  } else {
    Toast.error(res.message);
    if (res.errors) Object.entries(res.errors).forEach(([field, msg]) => {
      const input = document.querySelector(`#passwordForm [name="${field}"]`);
      if (input) { input.classList.add('is-invalid'); const e2 = input.parentElement.querySelector('.form-error'); if (e2) { e2.textContent = msg; e2.style.display = 'block'; } }
    });
  }
  btn.disabled = false;
});
JS;
require __DIR__ . '/../../includes/layout_end.php';
