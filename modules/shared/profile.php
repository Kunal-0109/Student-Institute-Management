<?php
/**
 * profile.php (Shared) — View/update own profile. Works for any role.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireLogin();

$db = Database::connection();

$stmt = $db->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute([':id' => Auth::id()]);
$user = $stmt->fetch();

// Role-specific extra info
$roleData = [];
if (Auth::hasRole('student')) {
    $stmt = $db->prepare(
        "SELECT s.*, c.name AS class_name, c.section FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.user_id = :uid"
    );
    $stmt->execute([':uid' => Auth::id()]);
    $roleData = $stmt->fetch() ?: [];
} elseif (Auth::hasRole('teacher')) {
    $stmt = $db->prepare(
        "SELECT t.*, d.name AS department_name FROM teachers t LEFT JOIN departments d ON d.id = t.department_id WHERE t.user_id = :uid"
    );
    $stmt->execute([':uid' => Auth::id()]);
    $roleData = $stmt->fetch() ?: [];
}

$pageTitle = 'My Profile';
$activePage = 'profile';
require __DIR__ . '/../../includes/layout_start.php';

$initials = '';
foreach (explode(' ', $user['full_name']) as $part) {
    $initials .= mb_strtoupper(mb_substr($part, 0, 1));
}
?>

<div class="page-header">
  <div><h2>My Profile</h2><div class="breadcrumb">Account / Profile</div></div>
</div>

<div class="form-row" style="grid-template-columns: 1fr 2fr; align-items:start;">
  <div class="card mb-0">
    <div class="card-body text-center">
      <div class="avatar-sm" style="width:90px;height:90px;font-size:1.8rem;margin:0 auto 1rem;overflow:hidden;">
        <?php if ($user['profile_photo']): ?>
          <img src="<?= BASE_URL ?>/assets/uploads/profiles/<?= Validator::escape($user['profile_photo']) ?>" style="width:100%;height:100%;object-fit:cover;" alt="Profile photo">
        <?php else: ?>
          <?= Validator::escape($initials) ?>
        <?php endif; ?>
      </div>
      <h3 style="margin-bottom:.2rem;"><?= Validator::escape($user['full_name']) ?></h3>
      <p class="text-muted" style="font-size:.85rem;text-transform:capitalize;"><?= Validator::escape(Auth::role()) ?></p>
      <span class="badge badge-<?= $user['status'] === 'active' ? 'success' : 'neutral' ?>"><?= Validator::escape($user['status']) ?></span>

      <form id="photoForm" enctype="multipart/form-data" style="margin-top:1.2rem;">
        <?= Csrf::field() ?>
        <input type="file" name="profile_photo" id="photoInput" accept="image/jpeg,image/png,image/webp" style="display:none;">
        <button type="button" class="btn btn-outline btn-sm btn-block" onclick="document.getElementById('photoInput').click()">📷 Change Photo</button>
      </form>
    </div>
  </div>

  <div class="card mb-0">
    <div class="card-header"><h3>Personal Information</h3></div>
    <div class="card-body">
      <form id="profileForm">
        <?= Csrf::field() ?>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Full Name <span class="req">*</span></label>
            <input type="text" name="full_name" class="form-control" value="<?= Validator::escape($user['full_name']) ?>" required maxlength="100">
            <div class="form-error"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Email <span class="req">*</span></label>
            <input type="email" name="email" class="form-control" value="<?= Validator::escape($user['email']) ?>" required maxlength="150">
            <div class="form-error"></div>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= Validator::escape($user['phone'] ?? '') ?>" maxlength="20">
          </div>
          <div class="form-group">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-control">
              <option value="">Select</option>
              <option value="male" <?= $user['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
              <option value="female" <?= $user['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
              <option value="other" <?= $user['gender'] === 'other' ? 'selected' : '' ?>>Other</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Address</label>
          <textarea name="address" class="form-control" rows="2" maxlength="500"><?= Validator::escape($user['address'] ?? '') ?></textarea>
        </div>

        <?php if (Auth::hasRole('student') && $roleData): ?>
          <hr style="border:none;border-top:1px solid var(--border-color);margin:1.2rem 0;">
          <h4 style="font-size:.88rem;margin-bottom:.8rem;">Academic Information (read-only)</h4>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Admission No.</label><input type="text" class="form-control" value="<?= Validator::escape($roleData['admission_no'] ?? '') ?>" disabled></div>
            <div class="form-group"><label class="form-label">Class</label><input type="text" class="form-control" value="<?= Validator::escape(($roleData['class_name'] ?? '—') . ($roleData['section'] ? ' - ' . $roleData['section'] : '')) ?>" disabled></div>
          </div>
        <?php elseif (Auth::hasRole('teacher') && $roleData): ?>
          <hr style="border:none;border-top:1px solid var(--border-color);margin:1.2rem 0;">
          <h4 style="font-size:.88rem;margin-bottom:.8rem;">Employment Information (read-only)</h4>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Employee Code</label><input type="text" class="form-control" value="<?= Validator::escape($roleData['employee_code'] ?? '') ?>" disabled></div>
            <div class="form-group"><label class="form-label">Department</label><input type="text" class="form-control" value="<?= Validator::escape($roleData['department_name'] ?? '—') ?>" disabled></div>
          </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary mt-1" id="profileSaveBtn">Save Changes</button>
      </form>
    </div>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
document.getElementById('profileForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  document.querySelectorAll('#profileForm .form-error').forEach(el => el.style.display = 'none');
  document.querySelectorAll('#profileForm .form-control').forEach(el => el.classList.remove('is-invalid'));
  const btn = document.getElementById('profileSaveBtn');
  btn.disabled = true;
  const res = await Http.post('profile_action.php?action=update', new FormData(e.target), true);
  if (res.success) {
    Toast.success(res.message);
  } else {
    Toast.error(res.message);
    if (res.errors) Object.entries(res.errors).forEach(([field, msg]) => {
      const input = document.querySelector(`#profileForm [name="${field}"]`);
      if (input) { input.classList.add('is-invalid'); const e2 = input.parentElement.querySelector('.form-error'); if (e2) { e2.textContent = msg; e2.style.display = 'block'; } }
    });
  }
  btn.disabled = false;
});

document.getElementById('photoInput').addEventListener('change', async (e) => {
  if (!e.target.files.length) return;
  const res = await Http.post('profile_action.php?action=photo', new FormData(document.getElementById('photoForm')), true);
  if (res.success) {
    Toast.success(res.message);
    setTimeout(() => location.reload(), 700);
  } else {
    Toast.error(res.message);
  }
});
JS;
require __DIR__ . '/../../includes/layout_end.php';
