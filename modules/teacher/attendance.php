<?php
/**
 * attendance.php (Teacher) — Mark attendance for classes this teacher teaches.
 * SECURITY: the class dropdown and the data query are both restricted to
 * classes this teacher is actually assigned to (class teacher or subject
 * teacher) - a teacher cannot view/mark attendance for arbitrary classes
 * even by manipulating the class_id query parameter.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('teacher');

$db = Database::connection();

$stmt = $db->prepare('SELECT id FROM teachers WHERE user_id = :uid');
$stmt->execute([':uid' => Auth::id()]);
$teacher = $stmt->fetch();
$teacherId = $teacher['id'] ?? 0;

$stmt = $db->prepare(
    "SELECT DISTINCT c.id, c.name, c.section FROM classes c
     LEFT JOIN class_courses cc ON cc.class_id = c.id
     WHERE c.class_teacher_id = :tid1 OR cc.teacher_id = :tid2
     ORDER BY c.name"
);
$stmt->execute([':tid1' => $teacherId, ':tid2' => $teacherId]);
$myClasses = $stmt->fetchAll();
$myClassIds = array_column($myClasses, 'id');

$classId = (int) ($_GET['class_id'] ?? 0);
// Enforce ownership: ignore the requested class_id if it's not one of this teacher's classes
if (!in_array($classId, $myClassIds, true)) {
    $classId = 0;
}

$date = Validator::sanitizeString($_GET['date'] ?? date('Y-m-d'));
if (!DateTime::createFromFormat('Y-m-d', $date)) {
    $date = date('Y-m-d');
}

$records = [];
if ($classId > 0) {
    $stmt = $db->prepare(
        "SELECT s.id AS student_id, u.full_name, s.roll_no,
                a.status, a.remarks
         FROM students s
         JOIN users u ON u.id = s.user_id
         LEFT JOIN attendance a ON a.student_id = s.id AND a.attendance_date = :date AND a.class_id = :class_id
         WHERE s.class_id = :class_id2
         ORDER BY s.roll_no, u.full_name"
    );
    $stmt->execute([':date' => $date, ':class_id' => $classId, ':class_id2' => $classId]);
    $records = $stmt->fetchAll();
}

$pageTitle = 'Attendance';
$activePage = 'attendance';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Attendance</h2><div class="breadcrumb">Teacher / Attendance</div></div>
</div>

<div class="card">
  <div class="card-body">
    <form method="GET" class="table-filters" style="margin-bottom:1.2rem;">
      <select name="class_id" class="form-control" id="classSelect" required>
        <option value="">Select a Class</option>
        <?php foreach ($myClasses as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= $classId === (int) $c['id'] ? 'selected' : '' ?>><?= Validator::escape($c['name'] . ($c['section'] ? ' - ' . $c['section'] : '')) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="date" name="date" class="form-control" value="<?= Validator::escape($date) ?>" max="<?= date('Y-m-d') ?>">
      <button type="submit" class="btn btn-outline btn-sm">Load</button>
    </form>

    <?php if ($classId > 0): ?>
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Roll No.</th><th>Student</th><th>Status</th><th>Remarks</th></tr></thead>
          <tbody>
          <?php if (empty($records)): ?>
            <tr><td colspan="4"><div class="empty-state"><div class="icon">🗓️</div>No students in this class.</div></td></tr>
          <?php else: foreach ($records as $r): ?>
            <tr data-student-id="<?= (int) $r['student_id'] ?>">
              <td><?= Validator::escape($r['roll_no'] ?? '—') ?></td>
              <td><?= Validator::escape($r['full_name']) ?></td>
              <td>
                <select class="form-control attendance-status" style="width:140px;">
                  <option value="">Unmarked</option>
                  <option value="present" <?= $r['status'] === 'present' ? 'selected' : '' ?>>Present</option>
                  <option value="absent" <?= $r['status'] === 'absent' ? 'selected' : '' ?>>Absent</option>
                  <option value="late" <?= $r['status'] === 'late' ? 'selected' : '' ?>>Late</option>
                  <option value="excused" <?= $r['status'] === 'excused' ? 'selected' : '' ?>>Excused</option>
                </select>
              </td>
              <td><input type="text" class="form-control attendance-remarks" value="<?= Validator::escape($r['remarks'] ?? '') ?>" maxlength="255" placeholder="Optional remarks"></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
      <?php if (!empty($records)): ?>
        <button class="btn btn-primary mt-1" id="saveAttendanceBtn">Save Attendance</button>
      <?php endif; ?>
    <?php else: ?>
      <div class="empty-state"><div class="icon">🗓️</div>Select one of your classes and a date to mark attendance.</div>
    <?php endif; ?>
  </div>
</div>

<?php
$classIdJs = $classId;
$dateJs = $date;
$actionUrl = BASE_URL . '/modules/admin/attendance_action.php?action=save';
$inlineScript = <<<JS
document.getElementById('classSelect').addEventListener('change', () => document.querySelector('form').submit());

const saveBtn = document.getElementById('saveAttendanceBtn');
if (saveBtn) {
  saveBtn.addEventListener('click', async () => {
    const rows = document.querySelectorAll('tr[data-student-id]');
    const records = Array.from(rows).map(row => ({
      student_id: row.getAttribute('data-student-id'),
      status: row.querySelector('.attendance-status').value,
      remarks: row.querySelector('.attendance-remarks').value,
    }));
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<span class="spinner"></span> Saving...';
    const res = await Http.post('{$actionUrl}', {
      class_id: {$classIdJs},
      date: '{$dateJs}',
      records: JSON.stringify(records),
    });
    if (res.success) Toast.success(res.message);
    else Toast.error(res.message);
    saveBtn.disabled = false;
    saveBtn.textContent = 'Save Attendance';
  });
}
JS;
require __DIR__ . '/../../includes/layout_end.php';
