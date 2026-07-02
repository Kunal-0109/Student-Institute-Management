<?php
/**
 * teachers.php (Admin) — Teacher management: list, search, filter, paginate.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();

$search = Validator::sanitizeString($_GET['search'] ?? '');
$deptFilter = (int) ($_GET['department_id'] ?? 0);

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE :search1 OR u.email LIKE :search2 OR t.employee_code LIKE :search3)';
    $params[':search1'] = "%{$search}%";
    $params[':search2'] = "%{$search}%";
    $params[':search3'] = "%{$search}%";
}
if ($deptFilter > 0) {
    $where[] = 't.department_id = :dept';
    $params[':dept'] = $deptFilter;
}
$whereSql = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM teachers t JOIN users u ON u.id = t.user_id WHERE {$whereSql}");
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();
$paginator = Paginator::fromRequest($totalItems);

$limit = !empty($paginator->perPage) ? (int)$paginator->perPage : 10;
$offset = !empty($paginator->offset) ? (int)$paginator->offset : 0;

$sql = "SELECT t.id, t.employee_code, t.designation, t.qualification, t.joining_date, t.salary,
               u.id AS user_id, u.full_name, u.email, u.phone, u.status,
               d.id AS department_id, d.name AS department_name
        FROM teachers t
        JOIN users u ON u.id = t.user_id
        LEFT JOIN departments d ON d.id = t.department_id
        WHERE {$whereSql}
        ORDER BY t.id DESC
        LIMIT {$paginator->perPage} OFFSET {$paginator->offset}";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$teachers = $stmt->fetchAll();

$departments = $db->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();

$pageTitle = 'Teacher Management';
$activePage = 'teachers';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div>
    <h2>Teacher Management</h2>
    <div class="breadcrumb">Admin / Teachers</div>
  </div>
  <button class="btn btn-primary" id="addTeacherBtn">+ Add Teacher</button>
</div>

<div class="card">
  <div class="card-body">
    <div class="table-toolbar">
      <form class="table-filters" id="filterForm" method="GET">
        <input type="text" name="search" class="form-control" placeholder="Search name, email, employee code..." value="<?= Validator::escape($search) ?>" id="searchInput">
        <select name="department_id" class="form-control">
          <option value="">All Departments</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= (int) $d['id'] ?>" <?= $deptFilter === (int) $d['id'] ? 'selected' : '' ?>><?= Validator::escape($d['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline btn-sm">Filter</button>
      </form>
      <div class="text-muted" style="font-size:.8rem;"><?= $totalItems ?> teacher(s) found</div>
    </div>

    <div class="table-wrapper">
      <table class="data-table">
        <thead>
          <tr><th>Teacher</th><th>Employee Code</th><th>Department</th><th>Designation</th><th>Contact</th><th>Status</th><th style="text-align:right;">Actions</th></tr>
        </thead>
        <tbody>
        <?php if (empty($teachers)): ?>
          <tr><td colspan="7"><div class="empty-state"><div class="icon">👨‍🏫</div>No teachers found.</div></td></tr>
        <?php else: foreach ($teachers as $t):
            $initials = mb_strtoupper(mb_substr($t['full_name'], 0, 1));
        ?>
          <tr>
            <td>
              <div class="d-flex align-center gap-sm">
                <span class="avatar-sm"><?= Validator::escape($initials) ?></span>
                <div>
                  <div style="font-weight:600;"><?= Validator::escape($t['full_name']) ?></div>
                  <div class="text-muted" style="font-size:.75rem;"><?= Validator::escape($t['email']) ?></div>
                </div>
              </div>
            </td>
            <td><?= Validator::escape($t['employee_code']) ?></td>
            <td><?= Validator::escape($t['department_name'] ?? '—') ?></td>
            <td><?= Validator::escape($t['designation'] ?? '—') ?></td>
            <td><?= Validator::escape($t['phone'] ?? '—') ?></td>
            <td>
              <?php $badgeClass = ['active' => 'success', 'inactive' => 'neutral', 'suspended' => 'danger'][$t['status']] ?? 'neutral'; ?>
              <span class="badge badge-<?= $badgeClass ?>"><?= Validator::escape($t['status']) ?></span>
            </td>
            <td style="text-align:right;">
              <button class="btn btn-outline btn-icon btn-sm edit-teacher"
                data-id="<?= (int) $t['id'] ?>"
                data-payload='<?= htmlspecialchars(json_encode($t), ENT_QUOTES, 'UTF-8') ?>' title="Edit">✏️</button>
              <button class="btn btn-outline btn-icon btn-sm delete-teacher" data-id="<?= (int) $t['id'] ?>" data-name="<?= Validator::escape($t['full_name']) ?>" title="Delete">🗑️</button>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?= $paginator->render(BASE_URL . '/modules/admin/teachers.php?search=' . urlencode($search) . '&department_id=' . $deptFilter) ?>
  </div>
</div>

<div class="modal-backdrop-custom" id="teacherModal">
  <div class="modal-box modal-lg">
    <div class="modal-header"><h3 id="teacherModalTitle">Add Teacher</h3><button class="modal-close" data-modal-close>&times;</button></div>
    <form id="teacherForm">
      <div class="modal-body">
        <?= Csrf::field() ?>
        <input type="hidden" name="teacher_id" id="teacher_id">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Full Name <span class="req">*</span></label>
            <input type="text" name="full_name" id="t_full_name" class="form-control" required maxlength="100">
            <div class="form-error"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Email <span class="req">*</span></label>
            <input type="email" name="email" id="t_email" class="form-control" required maxlength="150">
            <div class="form-error"></div>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" id="t_phone" class="form-control" maxlength="20">
          </div>
          <div class="form-group">
            <label class="form-label">Employee Code <span class="req">*</span></label>
            <input type="text" name="employee_code" id="t_employee_code" class="form-control" required maxlength="30">
            <div class="form-error"></div>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Department</label>
            <select name="department_id" id="t_department_id" class="form-control">
              <option value="">None</option>
              <?php foreach ($departments as $d): ?>
                <option value="<?= (int) $d['id'] ?>"><?= Validator::escape($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Designation</label>
            <input type="text" name="designation" id="t_designation" class="form-control" maxlength="100">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Qualification</label>
            <input type="text" name="qualification" id="t_qualification" class="form-control" maxlength="150">
          </div>
          <div class="form-group">
            <label class="form-label">Joining Date</label>
            <input type="date" name="joining_date" id="t_joining_date" class="form-control">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Salary</label>
            <input type="number" step="0.01" name="salary" id="t_salary" class="form-control">
          </div>
          <div class="form-group" id="t_passwordGroup">
            <label class="form-label">Initial Password <span class="req">*</span></label>
            <input type="password" name="password" id="t_password" class="form-control" minlength="8">
            <div class="form-hint">Leave blank when editing to keep current password.</div>
            <div class="form-error"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary" id="teacherSaveBtn">Save Teacher</button>
      </div>
    </form>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
document.getElementById('addTeacherBtn').addEventListener('click', () => {
  document.getElementById('teacherForm').reset();
  document.getElementById('teacher_id').value = '';
  document.getElementById('teacherModalTitle').textContent = 'Add Teacher';
  document.getElementById('t_password').required = true;
  document.querySelectorAll('#teacherForm .is-invalid').forEach(el => el.classList.remove('is-invalid'));
  Modal.open('teacherModal');
});

document.querySelectorAll('.edit-teacher').forEach(btn => {
  btn.addEventListener('click', () => {
    const t = JSON.parse(btn.getAttribute('data-payload'));
    document.getElementById('teacherForm').reset();
    document.getElementById('teacher_id').value = t.id;
    document.getElementById('t_full_name').value = t.full_name;
    document.getElementById('t_email').value = t.email;
    document.getElementById('t_phone').value = t.phone || '';
    document.getElementById('t_employee_code').value = t.employee_code;
    document.getElementById('t_department_id').value = t.department_id || '';
    document.getElementById('t_designation').value = t.designation || '';
    document.getElementById('t_qualification').value = t.qualification || '';
    document.getElementById('t_joining_date').value = t.joining_date || '';
    document.getElementById('t_salary').value = t.salary || '';
    document.getElementById('teacherModalTitle').textContent = 'Edit Teacher';
    document.getElementById('t_password').required = false;
    Modal.open('teacherModal');
  });
});

document.querySelectorAll('.delete-teacher').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.getAttribute('data-id');
    const name = btn.getAttribute('data-name');
    if (!confirmAction(`Delete teacher "${name}"? This cannot be undone.`)) return;
    const res = await Http.post('teachers_action.php?action=delete', { id });
    if (res.success) { Toast.success(res.message); setTimeout(() => location.reload(), 700); }
    else Toast.error(res.message);
  });
});

document.getElementById('teacherForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  document.querySelectorAll('#teacherForm .form-error').forEach(el => el.style.display = 'none');
  document.querySelectorAll('#teacherForm .form-control').forEach(el => el.classList.remove('is-invalid'));

  const saveBtn = document.getElementById('teacherSaveBtn');
  saveBtn.disabled = true;
  const original = saveBtn.textContent;
  saveBtn.innerHTML = '<span class="spinner"></span> Saving...';

  const isEdit = !!document.getElementById('teacher_id').value;
  const action = isEdit ? 'update' : 'create';
  const res = await Http.post(`teachers_action.php?action=${action}`, new FormData(e.target), true);

  if (res.success) {
    Toast.success(res.message);
    Modal.close('teacherModal');
    setTimeout(() => location.reload(), 700);
  } else {
    Toast.error(res.message || 'Failed to save teacher.');
    if (res.errors) {
      Object.entries(res.errors).forEach(([field, msg]) => {
        const input = document.getElementById('t_' + field) || document.querySelector(`[name="${field}"]`);
        if (input) {
          input.classList.add('is-invalid');
          const errEl = input.parentElement.querySelector('.form-error');
          if (errEl) { errEl.textContent = msg; errEl.style.display = 'block'; }
        }
      });
    }
  }
  saveBtn.disabled = false;
  saveBtn.textContent = original;
});

document.getElementById('searchInput').addEventListener('input', debounce(() => document.getElementById('filterForm').submit(), 500));
JS;
require __DIR__ . '/../../includes/layout_end.php';
