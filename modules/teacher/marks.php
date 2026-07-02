<?php
/**
 * marks.php (Teacher) — Enter/update marks for courses this teacher teaches.
 * SECURITY: course dropdown is restricted to class_courses rows where
 * teacher_id matches this teacher; marks_action.php double-checks this too.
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
    "SELECT cc.class_id, cc.course_id, c.name AS class_name, c.section, co.name AS course_name
     FROM class_courses cc
     JOIN classes c ON c.id = cc.class_id
     JOIN courses co ON co.id = cc.course_id
     WHERE cc.teacher_id = :tid
     ORDER BY c.name, co.name"
);
$stmt->execute([':tid' => $teacherId]);
$assignments = $stmt->fetchAll();

$exams = $db->query("SELECT id, name, academic_year FROM exams ORDER BY start_date DESC")->fetchAll();

$classId = (int) ($_GET['class_id'] ?? 0);
$courseId = (int) ($_GET['course_id'] ?? 0);
$examId = (int) ($_GET['exam_id'] ?? 0);

// Enforce ownership: the requested class/course pair must be one of this teacher's assignments
$isOwned = false;
foreach ($assignments as $a) {
    if ((int) $a['class_id'] === $classId && (int) $a['course_id'] === $courseId) {
        $isOwned = true;
        break;
    }
}
if (!$isOwned) {
    $classId = 0;
    $courseId = 0;
}

$records = [];
if ($classId > 0 && $courseId > 0 && $examId > 0) {
    $stmt = $db->prepare(
        "SELECT s.id AS student_id, u.full_name, s.roll_no, m.marks_obtained, m.max_marks, m.grade
         FROM students s
         JOIN users u ON u.id = s.user_id
         LEFT JOIN marks m ON m.student_id = s.id AND m.exam_id = :exam_id AND m.course_id = :course_id
         WHERE s.class_id = :class_id
         ORDER BY s.roll_no, u.full_name"
    );
    $stmt->execute([':exam_id' => $examId, ':course_id' => $courseId, ':class_id' => $classId]);
    $records = $stmt->fetchAll();
}

$pageTitle = 'Marks Entry';
$activePage = 'marks';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Marks Entry</h2><div class="breadcrumb">Teacher / Marks</div></div>
</div>

<div class="card">
  <div class="card-body">
    <form method="GET" class="table-filters" style="margin-bottom:1.2rem;">
      <select name="assignment" class="form-control" id="assignmentSelect" required>
        <option value="">Select Class & Course</option>
        <?php foreach ($assignments as $a): ?>
          <option value="<?= (int) $a['class_id'] ?>:<?= (int) $a['course_id'] ?>" <?= ($classId === (int) $a['class_id'] && $courseId === (int) $a['course_id']) ? 'selected' : '' ?>>
            <?= Validator::escape($a['class_name'] . ($a['section'] ? ' - ' . $a['section'] : '') . ' — ' . $a['course_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <input type="hidden" name="class_id" id="hiddenClassId" value="<?= (int) $classId ?>">
      <input type="hidden" name="course_id" id="hiddenCourseId" value="<?= (int) $courseId ?>">
      <select name="exam_id" class="form-control" required>
        <option value="">Select Exam</option>
        <?php foreach ($exams as $e): ?>
          <option value="<?= (int) $e['id'] ?>" <?= $examId === (int) $e['id'] ? 'selected' : '' ?>><?= Validator::escape($e['name']) ?> (<?= Validator::escape($e['academic_year']) ?>)</option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-outline btn-sm">Load</button>
    </form>

    <?php if (!empty($records)): ?>
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Roll No.</th><th>Student</th><th>Marks Obtained</th><th>Max Marks</th><th>Grade</th></tr></thead>
          <tbody>
          <?php foreach ($records as $r): ?>
            <tr data-student-id="<?= (int) $r['student_id'] ?>">
              <td><?= Validator::escape($r['roll_no'] ?? '—') ?></td>
              <td><?= Validator::escape($r['full_name']) ?></td>
              <td><input type="number" step="0.01" min="0" class="form-control marks-obtained" style="width:110px;" value="<?= $r['marks_obtained'] !== null ? Validator::escape((string) $r['marks_obtained']) : '' ?>"></td>
              <td><input type="number" step="0.01" min="0" class="form-control marks-max" style="width:110px;" value="<?= Validator::escape((string) ($r['max_marks'] ?? 100)) ?>"></td>
              <td><input type="text" class="form-control marks-grade" style="width:80px;" maxlength="5" value="<?= Validator::escape($r['grade'] ?? '') ?>"></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <button class="btn btn-primary mt-1" id="saveMarksBtn">Save Marks</button>
    <?php elseif ($classId && $courseId && $examId): ?>
      <div class="empty-state"><div class="icon">📝</div>No students found in this class.</div>
    <?php else: ?>
      <div class="empty-state"><div class="icon">📝</div>Select a class/course assignment and exam to enter marks.</div>
    <?php endif; ?>
  </div>
</div>

<?php
$examIdJs = $examId;
$courseIdJs = $courseId;
$marksActionUrl = BASE_URL . '/modules/admin/marks_action.php?action=save';
$inlineScript = <<<JS
document.getElementById('assignmentSelect').addEventListener('change', (e) => {
  const parts = (e.target.value || '0:0').split(':');
  document.getElementById('hiddenClassId').value = parts[0];
  document.getElementById('hiddenCourseId').value = parts[1];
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
    const res = await Http.post('{$marksActionUrl}', {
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
