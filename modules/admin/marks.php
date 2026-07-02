<?php
/**
 * marks.php (Admin) — View/manage exam marks by class, exam, and course.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();

$classId = (int) ($_GET['class_id'] ?? 0);
$examId = (int) ($_GET['exam_id'] ?? 0);
$courseId = (int) ($_GET['course_id'] ?? 0);

$classes = $db->query("SELECT id, name, section FROM classes ORDER BY name, section")->fetchAll();
$exams = $db->query("SELECT id, name, academic_year FROM exams ORDER BY start_date DESC")->fetchAll();

$courses = [];
if ($classId > 0) {
    $stmt = $db->prepare(
        "SELECT c.id, c.name FROM courses c JOIN class_courses cc ON cc.course_id = c.id WHERE cc.class_id = :cid ORDER BY c.name"
    );
    $stmt->execute([':cid' => $classId]);
    $courses = $stmt->fetchAll();
}

$records = [];
if ($classId > 0 && $examId > 0 && $courseId > 0) {
    $stmt = $db->prepare(
        "SELECT s.id AS student_id, u.full_name, s.roll_no,
                m.id AS mark_id, m.marks_obtained, m.max_marks, m.grade
         FROM students s
         JOIN users u ON u.id = s.user_id
         LEFT JOIN marks m ON m.student_id = s.id AND m.exam_id = :exam_id AND m.course_id = :course_id
         WHERE s.class_id = :class_id
         ORDER BY s.roll_no, u.full_name"
    );
    $stmt->execute([':exam_id' => $examId, ':course_id' => $courseId, ':class_id' => $classId]);
    $records = $stmt->fetchAll();
}

$pageTitle = 'Marks Management';
$activePage = 'marks';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Marks Management</h2><div class="breadcrumb">Admin / Marks</div></div>
</div>

<div class="card">
  <div class="card-body">
    <form method="GET" class="table-filters" style="margin-bottom:1.2rem;">
      <select name="class_id" class="form-control" id="classSelect" required>
        <option value="">Select Class</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= $classId === (int) $c['id'] ? 'selected' : '' ?>><?= Validator::escape($c['name'] . ($c['section'] ? ' - ' . $c['section'] : '')) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="exam_id" class="form-control" required>
        <option value="">Select Exam</option>
        <?php foreach ($exams as $e): ?>
          <option value="<?= (int) $e['id'] ?>" <?= $examId === (int) $e['id'] ? 'selected' : '' ?>><?= Validator::escape($e['name']) ?> (<?= Validator::escape($e['academic_year']) ?>)</option>
        <?php endforeach; ?>
      </select>
      <select name="course_id" class="form-control" required>
        <option value="">Select Course</option>
        <?php foreach ($courses as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= $courseId === (int) $c['id'] ? 'selected' : '' ?>><?= Validator::escape($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-outline btn-sm">Load</button>
    </form>

    <?php if (!empty($records)): ?>
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Roll No.</th><th>Student</th><th>Marks Obtained</th><th>Max Marks</th><th>Grade</th><th>%</th></tr></thead>
          <tbody>
          <?php foreach ($records as $r):
              $pct = $r['max_marks'] > 0 && $r['marks_obtained'] !== null ? round(($r['marks_obtained'] / $r['max_marks']) * 100, 1) : null;
          ?>
            <tr data-student-id="<?= (int) $r['student_id'] ?>">
              <td><?= Validator::escape($r['roll_no'] ?? '—') ?></td>
              <td><?= Validator::escape($r['full_name']) ?></td>
              <td><input type="number" step="0.01" min="0" class="form-control marks-obtained" style="width:110px;" value="<?= $r['marks_obtained'] !== null ? Validator::escape((string) $r['marks_obtained']) : '' ?>"></td>
              <td><input type="number" step="0.01" min="0" class="form-control marks-max" style="width:110px;" value="<?= Validator::escape((string) ($r['max_marks'] ?? 100)) ?>"></td>
              <td><input type="text" class="form-control marks-grade" style="width:80px;" maxlength="5" value="<?= Validator::escape($r['grade'] ?? '') ?>"></td>
              <td class="marks-pct"><?= $pct !== null ? $pct . '%' : '—' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <button class="btn btn-primary mt-1" id="saveMarksBtn">Save Marks</button>
    <?php elseif ($classId && $examId && $courseId): ?>
      <div class="empty-state"><div class="icon">📝</div>No students found in this class.</div>
    <?php else: ?>
      <div class="empty-state"><div class="icon">📝</div>Select class, exam, and course to view or enter marks.</div>
    <?php endif; ?>
  </div>
</div>

<?php
$examIdJs = $examId;
$courseIdJs = $courseId;
$inlineScript = <<<JS
// Reload the page on class change so the course dropdown repopulates server-side
document.getElementById('classSelect').addEventListener('change', (e) => {
  const url = new URL(window.location.href);
  url.searchParams.set('class_id', e.target.value);
  url.searchParams.delete('course_id');
  window.location.href = url.toString();
});

const saveBtn = document.getElementById('saveMarksBtn');
if (saveBtn) {
  saveBtn.addEventListener('click', async () => {
    const rows = document.querySelectorAll('tr[data-student-id]');
    const records = Array.from(rows).map(row => ({
      student_id: row.getAttribute('data-student-id'),
      marks_obtained: row.querySelector('.marks-obtained').value,
      max_marks: row.querySelector('.marks-max').value,
      grade: row.querySelector('.marks-grade').value,
    }));
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<span class="spinner"></span> Saving...';
    const res = await Http.post('marks_action.php?action=save', {
      exam_id: {$examIdJs},
      course_id: {$courseIdJs},
      records: JSON.stringify(records),
    });
    if (res.success) Toast.success(res.message);
    else Toast.error(res.message);
    saveBtn.disabled = false;
    saveBtn.textContent = 'Save Marks';
  });
}
JS;
require __DIR__ . '/../../includes/layout_end.php';
