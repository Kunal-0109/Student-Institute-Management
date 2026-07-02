<?php
/**
 * settings.php (Admin) — App-wide key-value settings editor.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();
$settings = $db->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);

// ---- Recent activity log (for the admin's awareness) ----------------------
$recentLogs = $db->query(
    "SELECT al.*, u.full_name FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id ORDER BY al.id DESC LIMIT 10"
)->fetchAll();

$pageTitle = 'Settings';
$activePage = 'settings';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Settings</h2><div class="breadcrumb">Admin / Settings</div></div>
</div>

<div class="form-row" style="grid-template-columns: 1.4fr 1fr; align-items:start;">
  <div class="card mb-0">
    <div class="card-header"><h3>General Settings</h3></div>
    <div class="card-body">
      <form id="settingsForm">
        <?= Csrf::field() ?>
        <div class="form-group">
          <label class="form-label">Institution Name</label>
          <input type="text" name="site_name" class="form-control" value="<?= Validator::escape($settings['site_name'] ?? '') ?>" maxlength="150">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Current Academic Year</label>
            <input type="text" name="academic_year" class="form-control" value="<?= Validator::escape($settings['academic_year'] ?? '') ?>" maxlength="20">
          </div>
          <div class="form-group">
            <label class="form-label">Timezone</label>
            <select name="timezone" class="form-control">
              <?php foreach (['Asia/Kolkata', 'Asia/Dubai', 'Asia/Karachi', 'UTC', 'America/New_York', 'Europe/London'] as $tz): ?>
                <option value="<?= $tz ?>" <?= ($settings['timezone'] ?? '') === $tz ? 'selected' : '' ?>><?= $tz ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Max Upload Size (MB)</label>
            <input type="number" name="max_upload_size_mb" class="form-control" min="1" max="50" value="<?= Validator::escape($settings['max_upload_size_mb'] ?? '5') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Maintenance Mode</label>
            <select name="maintenance_mode" class="form-control">
              <option value="0" <?= ($settings['maintenance_mode'] ?? '0') === '0' ? 'selected' : '' ?>>Off</option>
              <option value="1" <?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'selected' : '' ?>>On</option>
            </select>
          </div>
        </div>
        <button type="submit" class="btn btn-primary" id="settingsSaveBtn">Save Settings</button>
      </form>
    </div>
  </div>

  <div class="card mb-0">
    <div class="card-header"><h3>Recent Activity</h3></div>
    <div class="card-body" style="padding-top:.6rem;">
      <?php if (empty($recentLogs)): ?>
        <div class="empty-state" style="padding:1.5rem 0;"><div class="icon">📋</div>No activity yet.</div>
      <?php else: foreach ($recentLogs as $log): ?>
        <div style="padding:.55rem 0;border-bottom:1px solid var(--border-color);font-size:.8rem;">
          <strong><?= Validator::escape($log['full_name'] ?? 'System') ?></strong>
          <?= Validator::escape($log['description'] ?? $log['action']) ?>
          <div class="text-muted" style="font-size:.72rem;"><?= date('d M Y, h:i A', strtotime($log['created_at'])) ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
document.getElementById('settingsForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('settingsSaveBtn');
  btn.disabled = true;
  const original = btn.textContent;
  btn.innerHTML = '<span class="spinner"></span> Saving...';
  const res = await Http.post('settings_action.php?action=save', new FormData(e.target), true);
  if (res.success) Toast.success(res.message);
  else Toast.error(res.message);
  btn.disabled = false;
  btn.textContent = original;
});
JS;
require __DIR__ . '/../../includes/layout_end.php';
