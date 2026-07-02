<?php
/**
 * notices.php (Admin) — Create, view, and delete notices.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();

$countStmt = $db->query("SELECT COUNT(*) FROM notices");
$totalItems = (int) $countStmt->fetchColumn();
$paginator = Paginator::fromRequest($totalItems);

$stmt = $db->prepare(
    "SELECT n.*, u.full_name AS posted_by_name
     FROM notices n LEFT JOIN users u ON u.id = n.posted_by
     ORDER BY n.publish_date DESC, n.id DESC
     LIMIT {$paginator->perPage} OFFSET {$paginator->offset}"
);
$stmt->execute();
$notices = $stmt->fetchAll();

$pageTitle = 'Notice Management';
$activePage = 'notices';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Notice Management</h2><div class="breadcrumb">Admin / Notices</div></div>
  <button class="btn btn-primary" id="addNoticeBtn">+ New Notice</button>
</div>

<div class="card">
  <div class="card-body">
    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Title</th><th>Audience</th><th>Priority</th><th>Publish Date</th><th>Posted By</th><th style="text-align:right;">Actions</th></tr></thead>
        <tbody>
        <?php if (empty($notices)): ?>
          <tr><td colspan="6"><div class="empty-state"><div class="icon">📢</div>No notices posted yet.</div></td></tr>
        <?php else: foreach ($notices as $n):
            $prBadge = ['urgent' => 'danger', 'high' => 'warning', 'normal' => 'info', 'low' => 'neutral'][$n['priority']] ?? 'neutral';
        ?>
          <tr>
            <td><strong><?= Validator::escape($n['title']) ?></strong></td>
            <td><span class="badge badge-neutral"><?= Validator::escape($n['audience']) ?></span></td>
            <td><span class="badge badge-<?= $prBadge ?>"><?= Validator::escape($n['priority']) ?></span></td>
            <td><?= date('d M Y', strtotime($n['publish_date'])) ?></td>
            <td><?= Validator::escape($n['posted_by_name'] ?? '—') ?></td>
            <td style="text-align:right;">
              <button class="btn btn-outline btn-icon btn-sm view-notice" data-payload='<?= htmlspecialchars(json_encode($n), ENT_QUOTES, 'UTF-8') ?>' title="View">👁️</button>
              <button class="btn btn-outline btn-icon btn-sm delete-notice" data-id="<?= (int) $n['id'] ?>" data-title="<?= Validator::escape($n['title']) ?>" title="Delete">🗑️</button>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?= $paginator->render(BASE_URL . '/modules/admin/notices.php') ?>
  </div>
</div>

<div class="modal-backdrop-custom" id="noticeModal">
  <div class="modal-box">
    <div class="modal-header"><h3>Post New Notice</h3><button class="modal-close" data-modal-close>&times;</button></div>
    <form id="noticeForm">
      <div class="modal-body">
        <?= Csrf::field() ?>
        <div class="form-group">
          <label class="form-label">Title <span class="req">*</span></label>
          <input type="text" name="title" class="form-control" required maxlength="200">
          <div class="form-error"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Content <span class="req">*</span></label>
          <textarea name="content" class="form-control" rows="5" required></textarea>
          <div class="form-error"></div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Audience</label>
            <select name="audience" class="form-control">
              <option value="all">Everyone</option>
              <option value="admin">Admins Only</option>
              <option value="teacher">Teachers Only</option>
              <option value="student">Students Only</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-control">
              <option value="low">Low</option>
              <option value="normal" selected>Normal</option>
              <option value="high">High</option>
              <option value="urgent">Urgent</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Publish Date</label>
            <input type="date" name="publish_date" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Expiry Date</label>
            <input type="date" name="expiry_date" class="form-control">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Post Notice</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-backdrop-custom" id="viewNoticeModal">
  <div class="modal-box">
    <div class="modal-header"><h3 id="viewNoticeTitle">Notice</h3><button class="modal-close" data-modal-close>&times;</button></div>
    <div class="modal-body" id="viewNoticeBody"></div>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
document.getElementById('addNoticeBtn').addEventListener('click', () => Modal.open('noticeModal'));

document.querySelectorAll('.view-notice').forEach(btn => {
  btn.addEventListener('click', () => {
    const n = JSON.parse(btn.getAttribute('data-payload'));
    document.getElementById('viewNoticeTitle').textContent = n.title;
    document.getElementById('viewNoticeBody').innerHTML = `
      <p style="white-space:pre-wrap;">${n.content.replace(/</g, '&lt;')}</p>
      <hr>
      <div class="text-muted" style="font-size:.78rem;">Audience: ${n.audience} • Priority: ${n.priority} • Published: ${n.publish_date}</div>`;
    Modal.open('viewNoticeModal');
  });
});

document.querySelectorAll('.delete-notice').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.getAttribute('data-id');
    const title = btn.getAttribute('data-title');
    if (!confirmAction(`Delete notice "${title}"?`)) return;
    const res = await Http.post('notices_action.php?action=delete', { id });
    if (res.success) { Toast.success(res.message); setTimeout(() => location.reload(), 700); }
    else Toast.error(res.message);
  });
});

document.getElementById('noticeForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  document.querySelectorAll('#noticeForm .form-error').forEach(el => el.style.display = 'none');
  document.querySelectorAll('#noticeForm .form-control').forEach(el => el.classList.remove('is-invalid'));
  const btn = e.target.querySelector('button[type="submit"]');
  btn.disabled = true;
  const res = await Http.post('notices_action.php?action=create', new FormData(e.target), true);
  if (res.success) {
    Toast.success(res.message);
    Modal.close('noticeModal');
    setTimeout(() => location.reload(), 700);
  } else {
    Toast.error(res.message);
    if (res.errors) Object.entries(res.errors).forEach(([field, msg]) => {
      const input = document.querySelector(`#noticeForm [name="${field}"]`);
      if (input) { input.classList.add('is-invalid'); const e2 = input.parentElement.querySelector('.form-error'); if (e2) { e2.textContent = msg; e2.style.display = 'block'; } }
    });
  }
  btn.disabled = false;
});
JS;
require __DIR__ . '/../../includes/layout_end.php';
