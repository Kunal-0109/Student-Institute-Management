<?php
/**
 * courses.php (Admin) — Course/Subject management.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();

$search = Validator::sanitizeString($_GET['search'] ?? '');
$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(c.name LIKE :search1 OR c.code LIKE :search2)';
    $params[':search1'] = "%{$search}%";
    $params[':search2'] = "%{$search}%";
}
$whereSql = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM courses c WHERE {$whereSql}");
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();
$paginator = Paginator::fromRequest($totalItems);

$limit = !empty($paginator->perPage) ? (int)$paginator->perPage : 10;
$offset = !empty($paginator->offset) ? (int)$paginator->offset : 0;

$sql = "SELECT c.*, d.name AS department_name,
               (SELECT COUNT(*) FROM class_courses cc WHERE cc.course_id = c.id) AS class_count
        FROM courses c
        LEFT JOIN departments d ON d.id = c.department_id
        WHERE {$whereSql}
        ORDER BY c.id DESC
        LIMIT {$paginator->perPage} OFFSET {$paginator->offset}";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll();

$departments = $db->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();

$pageTitle = 'Course Management';
$activePage = 'courses';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Course Management</h2><div class="breadcrumb">Admin / Courses</div></div>
  <button class="btn btn-primary" id="addCourseBtn">+ Add Course</button>
</div>

<div class="card">
  <div class="card-body">
    <div class="table-toolbar">
      <form class="table-filters" id="filterForm" method="GET">
        <input type="text" name="search" class="form-control" placeholder="Search course name or code..." value="<?= Validator::escape($search) ?>" id="searchInput">
        <button type="submit" class="btn btn-outline btn-sm">Search</button>
      </form>
      <div class="text-muted" style="font-size:.8rem;"><?= $totalItems ?> course(s) found</div>
    </div>

    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Course</th><th>Code</th><th>Department</th><th>Credit Hrs</th><th>Classes</th><th style="text-align:right;">Actions</th></tr></thead>
        <tbody>
        <?php if (empty($courses)): ?>
          <tr><td colspan="6"><div class="empty-state"><div class="icon">📘</div>No courses found.</div></td></tr>
        <?php else: foreach ($courses as $c): ?>
          <tr>
            <td><strong><?= Validator::escape($c['name']) ?></strong><div class="text-muted" style="font-size:.74rem;"><?= Validator::escape($c['description'] ?? '') ?></div></td>
            <td><span class="badge badge-info"><?= Validator::escape($c['code']) ?></span></td>
            <td><?= Validator::escape($c['department_name'] ?? '—') ?></td>
            <td><?= (int) $c['credit_hours'] ?></td>
            <td><?= (int) $c['class_count'] ?></td>
            <td style="text-align:right;">
              <button class="btn btn-outline btn-icon btn-sm edit-course" data-payload='<?= htmlspecialchars(json_encode($c), ENT_QUOTES, 'UTF-8') ?>' title="Edit">✏️</button>
              <button class="btn btn-outline btn-icon btn-sm delete-course" data-id="<?= (int) $c['id'] ?>" data-name="<?= Validator::escape($c['name']) ?>" title="Delete">🗑️</button>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?= $paginator->render(BASE_URL . '/modules/admin/courses.php?search=' . urlencode($search)) ?>
  </div>
</div>

<div class="modal-backdrop-custom" id="courseModal">
  <div class="modal-box">
    <div class="modal-header"><h3 id="courseModalTitle">Add Course</h3><button class="modal-close" data-modal-close>&times;</button></div>
    <form id="courseForm">
      <div class="modal-body">
        <?= Csrf::field() ?>
        <input type="hidden" name="course_id" id="course_id">
        <div class="form-group">
          <label class="form-label">Course Name <span class="req">*</span></label>
          <input type="text" name="name" id="c_name" class="form-control" required maxlength="150">
          <div class="form-error"></div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Course Code <span class="req">*</span></label>
            <input type="text" name="code" id="c_code" class="form-control" required maxlength="30">
            <div class="form-error"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Credit Hours</label>
            <input type="number" name="credit_hours" id="c_credit_hours" class="form-control" min="1" max="10" value="3">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Department</label>
          <select name="department_id" id="c_department_id" class="form-control">
            <option value="">None</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= (int) $d['id'] ?>"><?= Validator::escape($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" id="c_description" class="form-control" rows="3" maxlength="1000"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary" id="courseSaveBtn">Save Course</button>
      </div>
    </form>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
document.getElementById('addCourseBtn').addEventListener('click', () => {
  document.getElementById('courseForm').reset();
  document.getElementById('course_id').value = '';
  document.getElementById('courseModalTitle').textContent = 'Add Course';
  Modal.open('courseModal');
});

document.querySelectorAll('.edit-course').forEach(btn => {
  btn.addEventListener('click', () => {
    const c = JSON.parse(btn.getAttribute('data-payload'));
    document.getElementById('courseForm').reset();
    document.getElementById('course_id').value = c.id;
    document.getElementById('c_name').value = c.name;
    document.getElementById('c_code').value = c.code;
    document.getElementById('c_credit_hours').value = c.credit_hours;
    document.getElementById('c_department_id').value = c.department_id || '';
    document.getElementById('c_description').value = c.description || '';
    document.getElementById('courseModalTitle').textContent = 'Edit Course';
    Modal.open('courseModal');
  });
});

document.querySelectorAll('.delete-course').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.getAttribute('data-id');
    const name = btn.getAttribute('data-name');
    if (!confirmAction(`Delete course "${name}"? This cannot be undone.`)) return;
    const res = await Http.post('courses_action.php?action=delete', { id });
    if (res.success) { Toast.success(res.message); setTimeout(() => location.reload(), 700); }
    else Toast.error(res.message);
  });
});

document.getElementById('courseForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  document.querySelectorAll('#courseForm .form-error').forEach(el => el.style.display = 'none');
  document.querySelectorAll('#courseForm .form-control').forEach(el => el.classList.remove('is-invalid'));
  const saveBtn = document.getElementById('courseSaveBtn');
  saveBtn.disabled = true;
  const isEdit = !!document.getElementById('course_id').value;
  const res = await Http.post(`courses_action.php?action=${isEdit ? 'update' : 'create'}`, new FormData(e.target), true);
  if (res.success) {
    Toast.success(res.message);
    Modal.close('courseModal');
    setTimeout(() => location.reload(), 700);
  } else {
    Toast.error(res.message);
    if (res.errors) Object.entries(res.errors).forEach(([field, msg]) => {
      const input = document.getElementById('c_' + field) || document.querySelector(`[name="${field}"]`);
      if (input) { input.classList.add('is-invalid'); const e2 = input.parentElement.querySelector('.form-error'); if (e2) { e2.textContent = msg; e2.style.display = 'block'; } }
    });
  }
  saveBtn.disabled = false;
});

document.getElementById('searchInput').addEventListener('input', debounce(() => document.getElementById('filterForm').submit(), 500));
JS;
require __DIR__ . '/../../includes/layout_end.php';
