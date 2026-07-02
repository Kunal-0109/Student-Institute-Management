<?php
/**
 * classes.php (Admin) — Class management (Grade/Section/Academic Year).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();

$search = Validator::sanitizeString($_GET['search'] ?? '');
$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(c.name LIKE :search1 OR c.section LIKE :search2)';
    $params[':search1'] = "%{$search}%";
    $params[':search2'] = "%{$search}%";
}
$whereSql = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM classes c WHERE {$whereSql}");
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();
$paginator = Paginator::fromRequest($totalItems);

$sql = "SELECT c.*, u.full_name AS teacher_name,
               (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) AS student_count
        FROM classes c
        LEFT JOIN teachers t ON t.id = c.class_teacher_id
        LEFT JOIN users u ON u.id = t.user_id
        WHERE {$whereSql}
        ORDER BY c.name, c.section
        LIMIT {$paginator->perPage} OFFSET {$paginator->offset}";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$classes = $stmt->fetchAll();

$limit = !empty($paginator->perPage) ? (int)$paginator->perPage : 10;
$offset = !empty($paginator->offset) ? (int)$paginator->offset : 0;


$teachers = $db->query(
    "SELECT t.id, u.full_name FROM teachers t JOIN users u ON u.id = t.user_id ORDER BY u.full_name"
)->fetchAll();

$pageTitle = 'Class Management';
$activePage = 'classes';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Class Management</h2><div class="breadcrumb">Admin / Classes</div></div>
  <button class="btn btn-primary" id="addClassBtn">+ Add Class</button>
</div>

<div class="card">
  <div class="card-body">
    <div class="table-toolbar">
      <form class="table-filters" id="filterForm" method="GET">
        <input type="text" name="search" class="form-control" placeholder="Search class name or section..." value="<?= Validator::escape($search) ?>" id="searchInput">
        <button type="submit" class="btn btn-outline btn-sm">Search</button>
      </form>
      <div class="text-muted" style="font-size:.8rem;"><?= $totalItems ?> class(es) found</div>
    </div>

    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Class</th><th>Academic Year</th><th>Class Teacher</th><th>Students</th><th>Capacity</th><th style="text-align:right;">Actions</th></tr></thead>
        <tbody>
        <?php if (empty($classes)): ?>
          <tr><td colspan="6"><div class="empty-state"><div class="icon">🏫</div>No classes found.</div></td></tr>
        <?php else: foreach ($classes as $c): ?>
          <tr>
            <td><strong><?= Validator::escape($c['name'] . ($c['section'] ? ' - ' . $c['section'] : '')) ?></strong></td>
            <td><?= Validator::escape($c['academic_year']) ?></td>
            <td><?= Validator::escape($c['teacher_name'] ?? '—') ?></td>
            <td><?= (int) $c['student_count'] ?> / <?= (int) $c['capacity'] ?></td>
            <td>
              <div class="progress-bar-track" style="width:80px;display:inline-block;">
                <div class="progress-bar-fill" style="width:<?= $c['capacity'] > 0 ? min(100, round($c['student_count'] / $c['capacity'] * 100)) : 0 ?>%;"></div>
              </div>
            </td>
            <td style="text-align:right;">
              <button class="btn btn-outline btn-icon btn-sm edit-class" data-payload='<?= htmlspecialchars(json_encode($c), ENT_QUOTES, 'UTF-8') ?>' title="Edit">✏️</button>
              <button class="btn btn-outline btn-icon btn-sm delete-class" data-id="<?= (int) $c['id'] ?>" data-name="<?= Validator::escape($c['name']) ?>" title="Delete">🗑️</button>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?= $paginator->render(BASE_URL . '/modules/admin/classes.php?search=' . urlencode($search)) ?>
  </div>
</div>

<div class="modal-backdrop-custom" id="classModal">
  <div class="modal-box">
    <div class="modal-header"><h3 id="classModalTitle">Add Class</h3><button class="modal-close" data-modal-close>&times;</button></div>
    <form id="classForm">
      <div class="modal-body">
        <?= Csrf::field() ?>
        <input type="hidden" name="class_id" id="cl_id">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Class Name <span class="req">*</span></label>
            <input type="text" name="name" id="cl_name" class="form-control" required maxlength="100" placeholder="e.g. Grade 10">
            <div class="form-error"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Section</label>
            <input type="text" name="section" id="cl_section" class="form-control" maxlength="20" placeholder="e.g. A">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Academic Year <span class="req">*</span></label>
            <input type="text" name="academic_year" id="cl_academic_year" class="form-control" required maxlength="20" placeholder="2025-2026">
            <div class="form-error"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Capacity</label>
            <input type="number" name="capacity" id="cl_capacity" class="form-control" min="1" max="200" value="40">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Class Teacher</label>
          <select name="class_teacher_id" id="cl_class_teacher_id" class="form-control">
            <option value="">None</option>
            <?php foreach ($teachers as $t): ?>
              <option value="<?= (int) $t['id'] ?>"><?= Validator::escape($t['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary" id="classSaveBtn">Save Class</button>
      </div>
    </form>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
document.getElementById('addClassBtn').addEventListener('click', () => {
  document.getElementById('classForm').reset();
  document.getElementById('cl_id').value = '';
  document.getElementById('classModalTitle').textContent = 'Add Class';
  Modal.open('classModal');
});

document.querySelectorAll('.edit-class').forEach(btn => {
  btn.addEventListener('click', () => {
    const c = JSON.parse(btn.getAttribute('data-payload'));
    document.getElementById('classForm').reset();
    document.getElementById('cl_id').value = c.id;
    document.getElementById('cl_name').value = c.name;
    document.getElementById('cl_section').value = c.section || '';
    document.getElementById('cl_academic_year').value = c.academic_year;
    document.getElementById('cl_capacity').value = c.capacity;
    document.getElementById('cl_class_teacher_id').value = c.class_teacher_id || '';
    document.getElementById('classModalTitle').textContent = 'Edit Class';
    Modal.open('classModal');
  });
});

document.querySelectorAll('.delete-class').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.getAttribute('data-id');
    const name = btn.getAttribute('data-name');
    if (!confirmAction(`Delete class "${name}"? Students assigned to it will become unassigned.`)) return;
    const res = await Http.post('classes_action.php?action=delete', { id });
    if (res.success) { Toast.success(res.message); setTimeout(() => location.reload(), 700); }
    else Toast.error(res.message);
  });
});

document.getElementById('classForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  document.querySelectorAll('#classForm .form-error').forEach(el => el.style.display = 'none');
  document.querySelectorAll('#classForm .form-control').forEach(el => el.classList.remove('is-invalid'));
  const saveBtn = document.getElementById('classSaveBtn');
  saveBtn.disabled = true;
  const isEdit = !!document.getElementById('cl_id').value;
  const res = await Http.post(`classes_action.php?action=${isEdit ? 'update' : 'create'}`, new FormData(e.target), true);
  if (res.success) {
    Toast.success(res.message);
    Modal.close('classModal');
    setTimeout(() => location.reload(), 700);
  } else {
    Toast.error(res.message);
    if (res.errors) Object.entries(res.errors).forEach(([field, msg]) => {
      const input = document.getElementById('cl_' + field) || document.querySelector(`[name="${field}"]`);
      if (input) { input.classList.add('is-invalid'); const e2 = input.parentElement.querySelector('.form-error'); if (e2) { e2.textContent = msg; e2.style.display = 'block'; } }
    });
  }
  saveBtn.disabled = false;
});

document.getElementById('searchInput').addEventListener('input', debounce(() => document.getElementById('filterForm').submit(), 900));
JS;
require __DIR__ . '/../../includes/layout_end.php';
