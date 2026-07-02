<?php
/**
 * classes.php (Teacher) — View classes assigned to this teacher, with rosters.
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
    "SELECT DISTINCT c.id, c.name, c.section, c.academic_year,
            (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) AS student_count,
            (c.class_teacher_id = :tid3) AS is_class_teacher
     FROM classes c
     LEFT JOIN class_courses cc ON cc.class_id = c.id
     WHERE c.class_teacher_id = :tid1 OR cc.teacher_id = :tid2
     ORDER BY c.name"
);
$stmt->execute([':tid1' => $teacherId, ':tid2' => $teacherId, ':tid3' => $teacherId]);
$classes = $stmt->fetchAll();

$selectedClassId = (int) ($_GET['class_id'] ?? 0);
$roster = [];
if ($selectedClassId > 0) {
    $stmt = $db->prepare(
        "SELECT s.id, s.roll_no, s.admission_no, u.full_name, u.email, u.phone, s.guardian_name, s.guardian_phone
         FROM students s JOIN users u ON u.id = s.user_id
         WHERE s.class_id = :cid ORDER BY s.roll_no, u.full_name"
    );
    $stmt->execute([':cid' => $selectedClassId]);
    $roster = $stmt->fetchAll();
}

$pageTitle = 'My Classes';
$activePage = 'my_classes';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>My Classes</h2><div class="breadcrumb">Teacher / My Classes</div></div>
</div>

<div class="form-row" style="grid-template-columns: 1fr; margin-bottom:1.2rem;">
  <div class="card mb-0">
    <div class="card-body">
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Class</th><th>Academic Year</th><th>Students</th><th>Role</th><th style="text-align:right;">Action</th></tr></thead>
          <tbody>
          <?php if (empty($classes)): ?>
            <tr><td colspan="5"><div class="empty-state"><div class="icon">🏫</div>No classes assigned to you yet.</div></td></tr>
          <?php else: foreach ($classes as $c): ?>
            <tr>
              <td><strong><?= Validator::escape($c['name'] . ($c['section'] ? ' - ' . $c['section'] : '')) ?></strong></td>
              <td><?= Validator::escape($c['academic_year']) ?></td>
              <td><?= (int) $c['student_count'] ?></td>
              <td><?= $c['is_class_teacher'] ? '<span class="badge badge-success">Class Teacher</span>' : '<span class="badge badge-info">Subject Teacher</span>' ?></td>
              <td style="text-align:right;"><a href="?class_id=<?= (int) $c['id'] ?>" class="btn btn-outline btn-sm">View Roster</a></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php if ($selectedClassId > 0): ?>
  <div class="card">
    <div class="card-header"><h3>Class Roster</h3></div>
    <div class="card-body">
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Roll No.</th><th>Student</th><th>Email</th><th>Phone</th><th>Guardian</th></tr></thead>
          <tbody>
          <?php if (empty($roster)): ?>
            <tr><td colspan="5"><div class="empty-state"><div class="icon">🎓</div>No students in this class.</div></td></tr>
          <?php else: foreach ($roster as $s): ?>
            <tr>
              <td><?= Validator::escape($s['roll_no'] ?? '—') ?></td>
              <td><?= Validator::escape($s['full_name']) ?><div class="text-muted" style="font-size:.74rem;"><?= Validator::escape($s['admission_no']) ?></div></td>
              <td><?= Validator::escape($s['email']) ?></td>
              <td><?= Validator::escape($s['phone'] ?? '—') ?></td>
              <td><?= Validator::escape($s['guardian_name'] ?? '—') ?> <?= $s['guardian_phone'] ? '(' . Validator::escape($s['guardian_phone']) . ')' : '' ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/layout_end.php'; ?>
