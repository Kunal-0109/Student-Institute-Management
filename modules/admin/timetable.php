<?php
/**
 * timetable.php (Admin) — View/manage weekly timetable per class.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();

$classId = (int) ($_GET['class_id'] ?? 0);
$classes = $db->query("SELECT id, name, section FROM classes ORDER BY name, section")->fetchAll();

$courses = [];
$entries = [];
if ($classId > 0) {
    $stmt = $db->prepare("SELECT c.id, c.name FROM courses c JOIN class_courses cc ON cc.course_id = c.id WHERE cc.class_id = :cid ORDER BY c.name");
    $stmt->execute([':cid' => $classId]);
    $courses = $stmt->fetchAll();

    $stmt = $db->prepare(
        "SELECT tt.*, c.name AS course_name, u.full_name AS teacher_name
         FROM timetables tt
         JOIN courses c ON c.id = tt.course_id
         LEFT JOIN teachers t ON t.id = tt.teacher_id
         LEFT JOIN users u ON u.id = t.user_id
         WHERE tt.class_id = :cid
         ORDER BY tt.day_of_week, tt.start_time"
    );
    $stmt->execute([':cid' => $classId]);
    $entries = $stmt->fetchAll();
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$grouped = array_fill_keys($days, []);
foreach ($entries as $e) {
    $grouped[$e['day_of_week']][] = $e;
}

$teachers = $db->query("SELECT t.id, u.full_name FROM teachers t JOIN users u ON u.id = t.user_id ORDER BY u.full_name")->fetchAll();

$pageTitle = 'Timetable Management';
$activePage = 'timetable';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Timetable Management</h2><div class="breadcrumb">Admin / Timetable</div></div>
  <?php if ($classId > 0): ?><button class="btn btn-primary" id="addSlotBtn">+ Add Slot</button><?php endif; ?>
</div>

<div class="card">
  <div class="card-body">
    <form method="GET" class="table-filters" style="margin-bottom:1.2rem;">
      <select name="class_id" class="form-control" id="classSelect" required onchange="this.form.submit()">
        <option value="">Select a Class</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= $classId === (int) $c['id'] ? 'selected' : '' ?>><?= Validator::escape($c['name'] . ($c['section'] ? ' - ' . $c['section'] : '')) ?></option>
        <?php endforeach; ?>
      </select>
    </form>

    <?php if ($classId > 0): ?>
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th style="width:120px;">Day</th><th>Schedule</th></tr></thead>
          <tbody>
          <?php foreach ($days as $day): ?>
            <tr>
              <td style="font-weight:600;vertical-align:top;"><?= $day ?></td>
              <td>
                <?php if (empty($grouped[$day])): ?>
                  <span class="text-muted" style="font-size:.8rem;">No classes scheduled</span>
                <?php else: foreach ($grouped[$day] as $e): ?>
                  <div class="d-flex align-center justify-between" style="padding:.5rem .7rem;background:var(--bg-body);border-radius:8px;margin-bottom:.4rem;">
                    <div>
                      <strong><?= Validator::escape($e['course_name']) ?></strong>
                      <span class="text-muted" style="font-size:.78rem;"> · <?= date('h:i A', strtotime($e['start_time'])) ?> - <?= date('h:i A', strtotime($e['end_time'])) ?> · Room <?= Validator::escape($e['room_no'] ?? '—') ?> · <?= Validator::escape($e['teacher_name'] ?? 'Unassigned') ?></span>
                    </div>
                    <button class="btn btn-outline btn-icon btn-sm delete-slot" data-id="<?= (int) $e['id'] ?>" title="Remove">🗑️</button>
                  </div>
                <?php endforeach; endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="empty-state"><div class="icon">⏰</div>Select a class to view its weekly timetable.</div>
    <?php endif; ?>
  </div>
</div>

<div class="modal-backdrop-custom" id="slotModal">
  <div class="modal-box">
    <div class="modal-header"><h3>Add Timetable Slot</h3><button class="modal-close" data-modal-close>&times;</button></div>
    <form id="slotForm">
      <div class="modal-body">
        <?= Csrf::field() ?>
        <input type="hidden" name="class_id" value="<?= (int) $classId ?>">
        <div class="form-group">
          <label class="form-label">Course <span class="req">*</span></label>
          <select name="course_id" class="form-control" required>
            <option value="">Select Course</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?= (int) $c['id'] ?>"><?= Validator::escape($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="form-error"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Teacher</label>
          <select name="teacher_id" class="form-control">
            <option value="">Unassigned</option>
            <?php foreach ($teachers as $t): ?>
              <option value="<?= (int) $t['id'] ?>"><?= Validator::escape($t['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Day of Week <span class="req">*</span></label>
          <select name="day_of_week" class="form-control" required>
            <?php foreach ($days as $d): ?><option value="<?= $d ?>"><?= $d ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Start Time <span class="req">*</span></label>
            <input type="time" name="start_time" class="form-control" required>
            <div class="form-error"></div>
          </div>
          <div class="form-group">
            <label class="form-label">End Time <span class="req">*</span></label>
            <input type="time" name="end_time" class="form-control" required>
            <div class="form-error"></div>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Room No.</label>
          <input type="text" name="room_no" class="form-control" maxlength="30">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Add Slot</button>
      </div>
    </form>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
const addBtn = document.getElementById('addSlotBtn');
if (addBtn) addBtn.addEventListener('click', () => Modal.open('slotModal'));

document.querySelectorAll('.delete-slot').forEach(btn => {
  btn.addEventListener('click', async () => {
    if (!confirmAction('Remove this timetable slot?')) return;
    const res = await Http.post('timetable_action.php?action=delete', { id: btn.getAttribute('data-id') });
    if (res.success) { Toast.success(res.message); setTimeout(() => location.reload(), 700); }
    else Toast.error(res.message);
  });
});

const slotForm = document.getElementById('slotForm');
if (slotForm) {
  slotForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    document.querySelectorAll('#slotForm .form-error').forEach(el => el.style.display = 'none');
    document.querySelectorAll('#slotForm .form-control').forEach(el => el.classList.remove('is-invalid'));
    const btn = e.target.querySelector('button[type="submit"]');
    btn.disabled = true;
    const res = await Http.post('timetable_action.php?action=create', new FormData(e.target), true);
    if (res.success) {
      Toast.success(res.message);
      Modal.close('slotModal');
      setTimeout(() => location.reload(), 700);
    } else {
      Toast.error(res.message);
      if (res.errors) Object.entries(res.errors).forEach(([field, msg]) => {
        const input = document.querySelector(`#slotForm [name="${field}"]`);
        if (input) { input.classList.add('is-invalid'); const e2 = input.parentElement.querySelector('.form-error'); if (e2) { e2.textContent = msg; e2.style.display = 'block'; } }
      });
    }
    btn.disabled = false;
  });
}
JS;
require __DIR__ . '/../../includes/layout_end.php';
