<?php
/**
 * students.php (Admin) — Student management: list, search, filter, paginate.
 * Create/Update/Delete are handled via AJAX (students_action.php) + modals.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();

// ---- Build filtered query -----------------------------------------------
$search = Validator::sanitizeString($_GET['search'] ?? '');
$classFilter = (int) ($_GET['class_id'] ?? 0);
$statusFilter = Validator::sanitizeString($_GET['status'] ?? '');

$where = ['1=1'];
$params = [];

if ($search !== '') {
    $where[] = '(u.full_name LIKE :search1 OR u.email LIKE :search2 OR s.admission_no LIKE :search3)';
    $params[':search1'] = "%{$search}%";
    $params[':search2'] = "%{$search}%";
    $params[':search3'] = "%{$search}%";
}
if ($classFilter > 0) {
    $where[] = 's.class_id = :class_id';
    $params[':class_id'] = $classFilter;
}
if ($statusFilter !== '' && in_array($statusFilter, ['active', 'inactive', 'suspended'], true)) {
    $where[] = 'u.status = :status';
    $params[':status'] = $statusFilter;
}
$whereSql = implode(' AND ', $where);

// ---- Count for pagination -------------------------------------------------
$countStmt = $db->prepare(
    "SELECT COUNT(*) FROM students s JOIN users u ON u.id = s.user_id WHERE {$whereSql}"
);
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();

$paginator = Paginator::fromRequest($totalItems, DEFAULT_PAGE_SIZE);

// ---- Fetch page of students -----------------------------------------------
$sql = "SELECT s.id, s.admission_no, s.roll_no, s.guardian_name, s.guardian_phone, s.blood_group,
               u.id AS user_id, u.full_name, u.email, u.phone, u.gender, u.status, u.profile_photo,
               c.id AS class_id, c.name AS class_name, c.section
        FROM students s
        JOIN users u ON u.id = s.user_id
        LEFT JOIN classes c ON c.id = s.class_id
        WHERE {$whereSql}
        ORDER BY s.id DESC
        LIMIT {$paginator->perPage} OFFSET {$paginator->offset}";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$limit = !empty($paginator->perPage) ? (int)$paginator->perPage : 10;
$offset = !empty($paginator->offset) ? (int)$paginator->offset : 0;

// ---- Classes for the filter dropdown + modal form -------------------------
$classes = $db->query("SELECT id, name, section FROM classes ORDER BY name, section")->fetchAll();

$pageTitle = 'Student Management';
$activePage = 'students';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div>
    <h2>Student Management</h2>
    <div class="breadcrumb">Admin / Students</div>
  </div>
  <button class="btn btn-primary" id="addStudentBtn">+ Add Student</button>
</div>

<div class="card">
  <div class="card-body">
    <div class="table-toolbar">
      <form class="table-filters" id="filterForm" method="GET">
        <input type="text" name="search" class="form-control" placeholder="Search name, email, admission no..." value="<?= Validator::escape($search) ?>" id="searchInput">
        <select name="class_id" class="form-control" id="classFilter">
          <option value="">All Classes</option>
          <?php foreach ($classes as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $classFilter === (int) $c['id'] ? 'selected' : '' ?>>
              <?= Validator::escape($c['name'] . ($c['section'] ? ' - ' . $c['section'] : '')) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="status" class="form-control" id="statusFilter">
          <option value="">All Status</option>
          <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          <option value="suspended" <?= $statusFilter === 'suspended' ? 'selected' : '' ?>>Suspended</option>
        </select>
        <button type="submit" class="btn btn-outline btn-sm">Filter</button>
      </form>
      <div class="text-muted" style="font-size:.8rem;"><?= $totalItems ?> student(s) found</div>
    </div>

    <div class="table-wrapper">
      <table class="data-table">
        <thead>
          <tr>
            <th>Student</th>
            <th>Admission No.</th>
            <th>Class</th>
            <th>Guardian</th>
            <th>Contact</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($students)): ?>
          <tr><td colspan="7"><div class="empty-state"><div class="icon">🎓</div>No students found matching your criteria.</div></td></tr>
        <?php else: foreach ($students as $s):
            $initials = mb_strtoupper(mb_substr($s['full_name'], 0, 1));
        ?>
          <tr>
            <td>
              <div class="d-flex align-center gap-sm">
                <span class="avatar-sm"><?= Validator::escape($initials) ?></span>
                <div>
                  <div style="font-weight:600;"><?= Validator::escape($s['full_name']) ?></div>
                  <div class="text-muted" style="font-size:.75rem;"><?= Validator::escape($s['email']) ?></div>
                </div>
              </div>
            </td>
            <td><?= Validator::escape($s['admission_no']) ?></td>
            <td><?= $s['class_name'] ? Validator::escape($s['class_name'] . ($s['section'] ? ' - ' . $s['section'] : '')) : '<span class="text-muted">Unassigned</span>' ?></td>
            <td><?= Validator::escape($s['guardian_name'] ?? '—') ?></td>
            <td><?= Validator::escape($s['phone'] ?? $s['guardian_phone'] ?? '—') ?></td>
            <td>
              <?php $badgeClass = ['active' => 'success', 'inactive' => 'neutral', 'suspended' => 'danger'][$s['status']] ?? 'neutral'; ?>
              <span class="badge badge-<?= $badgeClass ?>"><?= Validator::escape($s['status']) ?></span>
            </td>
            <td style="text-align:right;">
              <button class="btn btn-outline btn-icon btn-sm view-student" data-id="<?= (int) $s['id'] ?>" title="View">👁️</button>
              <button class="btn btn-outline btn-icon btn-sm edit-student" data-id="<?= (int) $s['id'] ?>" title="Edit">✏️</button>
              <button class="btn btn-outline btn-icon btn-sm delete-student" data-id="<?= (int) $s['id'] ?>" data-name="<?= Validator::escape($s['full_name']) ?>" title="Delete">🗑️</button>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <?= $paginator->render(BASE_URL . '/modules/admin/students.php?search=' . urlencode($search) . '&class_id=' . $classFilter . '&status=' . urlencode($statusFilter)) ?>
  </div>
</div>

<!-- Add/Edit Student Modal -->
<div class="modal-backdrop-custom" id="studentModal">
  <div class="modal-box modal-lg">
    <div class="modal-header">
      <h3 id="studentModalTitle">Add Student</h3>
      <button class="modal-close" data-modal-close>&times;</button>
    </div>
    <form id="studentForm" enctype="multipart/form-data">
      <div class="modal-body">
        <?= Csrf::field() ?>
        <input type="hidden" name="student_id" id="student_id">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Full Name <span class="req">*</span></label>
            <input type="text" name="full_name" id="full_name" class="form-control" required maxlength="100">
            <div class="form-error"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Email <span class="req">*</span></label>
            <input type="email" name="email" id="email" class="form-control" required maxlength="150">
            <div class="form-error"></div>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" id="phone" class="form-control" maxlength="20">
          </div>
          <div class="form-group">
            <label class="form-label">Gender</label>
            <select name="gender" id="gender" class="form-control">
              <option value="">Select</option>
              <option value="male">Male</option>
              <option value="female">Female</option>
              <option value="other">Other</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" id="dob" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">Admission No. <span class="req">*</span></label>
            <input type="text" name="admission_no" id="admission_no" class="form-control" required maxlength="30">
            <div class="form-error"></div>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Roll No.</label>
            <input type="text" name="roll_no" id="roll_no" class="form-control" maxlength="20">
          </div>
          <div class="form-group">
            <label class="form-label">Class</label>
            <select name="class_id" id="class_id" class="form-control">
              <option value="">Unassigned</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= Validator::escape($c['name'] . ($c['section'] ? ' - ' . $c['section'] : '')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Guardian Name</label>
            <input type="text" name="guardian_name" id="guardian_name" class="form-control" maxlength="100">
          </div>
          <div class="form-group">
            <label class="form-label">Guardian Phone</label>
            <input type="text" name="guardian_phone" id="guardian_phone" class="form-control" maxlength="20">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Guardian Relation</label>
            <input type="text" name="guardian_relation" id="guardian_relation" class="form-control" placeholder="Father / Mother / Guardian" maxlength="50">
          </div>
          <div class="form-group">
            <label class="form-label">Blood Group</label>
            <input type="text" name="blood_group" id="blood_group" class="form-control" maxlength="5" placeholder="e.g. O+">
          </div>
        </div>
        <div class="form-group" id="passwordGroup">
          <label class="form-label">Initial Password <span class="req">*</span></label>
          <input type="password" name="password" id="password" class="form-control" minlength="8">
          <div class="form-hint">At least 8 characters with a letter and a number. Leave blank when editing to keep current password.</div>
          <div class="form-error"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Profile Photo</label>
          <input type="file" name="profile_photo" id="profile_photo" class="form-control" accept="image/jpeg,image/png,image/webp">
          <div class="form-hint">JPEG, PNG, or WEBP. Max 5MB.</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary" id="studentSaveBtn">Save Student</button>
      </div>
    </form>
  </div>
</div>

<!-- View Student Modal -->
<div class="modal-backdrop-custom" id="viewStudentModal">
  <div class="modal-box">
    <div class="modal-header"><h3>Student Details</h3><button class="modal-close" data-modal-close>&times;</button></div>
    <div class="modal-body" id="viewStudentBody">Loading...</div>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
const studentModal = 'studentModal';

document.getElementById('addStudentBtn').addEventListener('click', () => {
  document.getElementById('studentForm').reset();
  document.getElementById('student_id').value = '';
  document.getElementById('studentModalTitle').textContent = 'Add Student';
  document.getElementById('passwordGroup').style.display = 'block';
  document.getElementById('password').required = true;
  document.querySelectorAll('#studentForm .is-invalid').forEach(el => el.classList.remove('is-invalid'));
  Modal.open(studentModal);
});

document.querySelectorAll('.edit-student').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.getAttribute('data-id');
    const res = await Http.get(`students_action.php?action=get&id=${id}`);
    if (!res.success) { Toast.error(res.message); return; }
    const s = res.data;
    document.getElementById('studentForm').reset();
    document.getElementById('student_id').value = s.id;
    document.getElementById('full_name').value = s.full_name;
    document.getElementById('email').value = s.email;
    document.getElementById('phone').value = s.phone || '';
    document.getElementById('gender').value = s.gender || '';
    document.getElementById('dob').value = s.dob || '';
    document.getElementById('admission_no').value = s.admission_no;
    document.getElementById('roll_no').value = s.roll_no || '';
    document.getElementById('class_id').value = s.class_id || '';
    document.getElementById('guardian_name').value = s.guardian_name || '';
    document.getElementById('guardian_phone').value = s.guardian_phone || '';
    document.getElementById('guardian_relation').value = s.guardian_relation || '';
    document.getElementById('blood_group').value = s.blood_group || '';
    document.getElementById('studentModalTitle').textContent = 'Edit Student';
    document.getElementById('passwordGroup').style.display = 'block';
    document.getElementById('password').required = false;
    Modal.open(studentModal);
  });
});

document.querySelectorAll('.view-student').forEach(btn => {
  btn.addEventListener('click', async () => {
    Modal.open('viewStudentModal');
    const id = btn.getAttribute('data-id');
    const body = document.getElementById('viewStudentBody');
    body.innerHTML = 'Loading...';
    const res = await Http.get(`students_action.php?action=get&id=${id}`);
    if (!res.success) { body.innerHTML = '<p class="text-muted">Could not load student details.</p>'; return; }
    const s = res.data;
    body.innerHTML = `
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.9rem;font-size:.85rem;">
        <div><span class="text-muted">Full Name</span><br><strong>${s.full_name}</strong></div>
        <div><span class="text-muted">Email</span><br><strong>${s.email}</strong></div>
        <div><span class="text-muted">Admission No.</span><br><strong>${s.admission_no}</strong></div>
        <div><span class="text-muted">Roll No.</span><br><strong>${s.roll_no || '—'}</strong></div>
        <div><span class="text-muted">Class</span><br><strong>${s.class_name || 'Unassigned'}</strong></div>
        <div><span class="text-muted">Phone</span><br><strong>${s.phone || '—'}</strong></div>
        <div><span class="text-muted">Guardian</span><br><strong>${s.guardian_name || '—'}</strong></div>
        <div><span class="text-muted">Guardian Phone</span><br><strong>${s.guardian_phone || '—'}</strong></div>
        <div><span class="text-muted">Blood Group</span><br><strong>${s.blood_group || '—'}</strong></div>
        <div><span class="text-muted">Status</span><br><strong>${s.status}</strong></div>
      </div>`;
  });
});

document.querySelectorAll('.delete-student').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.getAttribute('data-id');
    const name = btn.getAttribute('data-name');
    if (!confirmAction(`Are you sure you want to delete student "${name}"? This action cannot be undone.`)) return;
    const res = await Http.post(`students_action.php?action=delete`, { id });
    if (res.success) { Toast.success(res.message); setTimeout(() => location.reload(), 700); }
    else Toast.error(res.message);
  });
});

document.getElementById('studentForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  document.querySelectorAll('#studentForm .form-error').forEach(el => { el.style.display = 'none'; });
  document.querySelectorAll('#studentForm .form-control').forEach(el => el.classList.remove('is-invalid'));

  const saveBtn = document.getElementById('studentSaveBtn');
  saveBtn.disabled = true;
  const original = saveBtn.textContent;
  saveBtn.innerHTML = '<span class="spinner"></span> Saving...';

  const isEdit = !!document.getElementById('student_id').value;
  const action = isEdit ? 'update' : 'create';
  const formData = new FormData(e.target);

  const res = await Http.post(`students_action.php?action=${action}`, formData, true);
  if (res.success) {
    Toast.success(res.message);
    Modal.close(studentModal);
    setTimeout(() => location.reload(), 700);
  } else {
    Toast.error(res.message || 'Failed to save student.');
    if (res.errors) {
      Object.entries(res.errors).forEach(([field, msg]) => {
        const input = document.getElementById(field);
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

// Debounced live search
const searchInput = document.getElementById('searchInput');
searchInput.addEventListener('input', debounce(() => document.getElementById('filterForm').submit(), 800));
JS;
require __DIR__ . '/../../includes/layout_end.php';
