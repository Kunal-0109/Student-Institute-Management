<?php
/**
 * marks.php (Student) — View own exam marks, grouped by exam.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('student');

$db = Database::connection();

$stmt = $db->prepare('SELECT id FROM students WHERE user_id = :uid');
$stmt->execute([':uid' => Auth::id()]);
$student = $stmt->fetch();
$studentId = $student['id'] ?? 0;

$stmt = $db->prepare(
    "SELECT e.id AS exam_id, e.name AS exam_name, e.academic_year,
            co.name AS course_name, m.marks_obtained, m.max_marks, m.grade
     FROM marks m
     JOIN exams e ON e.id = m.exam_id
     JOIN courses co ON co.id = m.course_id
     WHERE m.student_id = :sid
     ORDER BY e.start_date DESC, co.name"
);
$stmt->execute([':sid' => $studentId]);
$allMarks = $stmt->fetchAll();

$grouped = [];
foreach ($allMarks as $m) {
    $grouped[$m['exam_name']][] = $m;
}

$pageTitle = 'My Marks';
$activePage = 'marks';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>My Marks</h2><div class="breadcrumb">Student / Marks</div></div>
</div>

<?php if (empty($grouped)): ?>
  <div class="card"><div class="card-body"><div class="empty-state"><div class="icon">📝</div>No marks have been recorded yet.</div></div></div>
<?php else: foreach ($grouped as $examName => $rows):
    $totalObtained = array_sum(array_column($rows, 'marks_obtained'));
    $totalMax = array_sum(array_column($rows, 'max_marks'));
    $overallPct = $totalMax > 0 ? round($totalObtained / $totalMax * 100, 1) : 0;
?>
  <div class="card mb-0" style="margin-bottom:1.2rem;">
    <div class="card-header">
      <h3><?= Validator::escape($examName) ?></h3>
      <span class="badge badge-info">Overall: <?= $overallPct ?>%</span>
    </div>
    <div class="card-body">
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Course</th><th>Marks Obtained</th><th>Max Marks</th><th>Percentage</th><th>Grade</th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r):
              $pct = $r['max_marks'] > 0 ? round($r['marks_obtained'] / $r['max_marks'] * 100, 1) : 0;
          ?>
            <tr>
              <td><?= Validator::escape($r['course_name']) ?></td>
              <td><?= Validator::escape((string) $r['marks_obtained']) ?></td>
              <td><?= Validator::escape((string) $r['max_marks']) ?></td>
              <td>
                <div class="d-flex align-center gap-sm">
                  <div class="progress-bar-track" style="width:80px;"><div class="progress-bar-fill" style="width:<?= $pct ?>%;"></div></div>
                  <span><?= $pct ?>%</span>
                </div>
              </td>
              <td><span class="badge badge-neutral"><?= Validator::escape($r['grade'] ?? '—') ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endforeach; endif; ?>

<?php require __DIR__ . '/../../includes/layout_end.php'; ?>
