<?php
/**
 * dashboard.php (Student) — Personal overview: attendance %, recent marks,
 * fee status, today's schedule, notices.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('student');

$db = Database::connection();

$stmt = $db->prepare('SELECT s.* FROM students s WHERE s.user_id = :uid');
$stmt->execute([':uid' => Auth::id()]);
$student = $stmt->fetch();

if (!$student) {
    // Edge case: a user has the 'student' role but no matching students row.
    http_response_code(500);
    die('Student profile not found. Please contact the administrator.');
}
$studentId = (int) $student['id'];
$classId = $student['class_id'];

// ---- Attendance percentage (all-time) -------------------------------------
$stmt = $db->prepare(
    "SELECT SUM(status='present') AS present_count, COUNT(*) AS total_count FROM attendance WHERE student_id = :sid"
);
$stmt->execute([':sid' => $studentId]);
$attRow = $stmt->fetch();
$attendancePct = ($attRow['total_count'] ?? 0) > 0 ? round(($attRow['present_count'] / $attRow['total_count']) * 100, 1) : null;

// ---- Average marks (latest exam) -------------------------------------------
$stmt = $db->prepare(
    "SELECT AVG(marks_obtained / max_marks * 100) AS avg_pct
     FROM marks WHERE student_id = :sid AND exam_id = (SELECT id FROM exams ORDER BY start_date DESC LIMIT 1)"
);
$stmt->execute([':sid' => $studentId]);
$avgMarksPct = $stmt->fetchColumn();
$avgMarksPct = $avgMarksPct !== null ? round((float) $avgMarksPct, 1) : null;

// ---- Fee status --------------------------------------------------------
$stmt = $db->prepare(
    "SELECT COALESCE(SUM(fs.amount), 0) AS total_due, COALESCE(SUM(fp.amount_paid), 0) AS total_paid
     FROM fee_structures fs
     LEFT JOIN fee_payments fp ON fp.fee_structure_id = fs.id AND fp.student_id = :sid
     WHERE fs.class_id = :cid OR fs.class_id IS NULL"
);
$stmt->execute([':sid' => $studentId, ':cid' => $classId]);
$feeRow = $stmt->fetch();
$feeDue = max(0, (float) $feeRow['total_due'] - (float) $feeRow['total_paid']);

// ---- Today's schedule ----------------------------------------------------
$todaySchedule = [];
if ($classId) {
    $stmt = $db->prepare(
        "SELECT tt.*, co.name AS course_name, u.full_name AS teacher_name
         FROM timetables tt
         JOIN courses co ON co.id = tt.course_id
         LEFT JOIN teachers t ON t.id = tt.teacher_id
         LEFT JOIN users u ON u.id = t.user_id
         WHERE tt.class_id = :cid AND tt.day_of_week = :day
         ORDER BY tt.start_time"
    );
    $stmt->execute([':cid' => $classId, ':day' => date('l')]);
    $todaySchedule = $stmt->fetchAll();
}

// ---- Recent notices --------------------------------------------------------
$recentNotices = $db->query(
    "SELECT title, priority, publish_date FROM notices WHERE audience IN ('all','student') ORDER BY publish_date DESC, id DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Student Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div>
    <h2>Hi, <?= Validator::escape(explode(' ', (string) Auth::name())[0]) ?> 👋</h2>
    <div class="breadcrumb">Here's your academic summary.</div>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="icon-box bg-tint-success">✅</div>
    <div><div class="stat-value"><?= $attendancePct !== null ? $attendancePct . '%' : '—' ?></div><div class="stat-label">Attendance</div></div>
  </div>
  <div class="stat-card">
    <div class="icon-box bg-tint-primary">📝</div>
    <div><div class="stat-value"><?= $avgMarksPct !== null ? $avgMarksPct . '%' : '—' ?></div><div class="stat-label">Latest Avg. Score</div></div>
  </div>
  <div class="stat-card">
    <div class="icon-box bg-tint-warning">💰</div>
    <div><div class="stat-value">₹<?= number_format($feeDue, 0) ?></div><div class="stat-label">Fee Due</div></div>
  </div>
  <div class="stat-card">
    <div class="icon-box bg-tint-danger">📅</div>
    <div><div class="stat-value"><?= count($todaySchedule) ?></div><div class="stat-label">Classes Today</div></div>
  </div>
</div>

<div class="form-row" style="grid-template-columns: 1.3fr 1fr; align-items:start;">
  <div class="card mb-0">
    <div class="card-header"><h3>Today's Schedule (<?= date('l') ?>)</h3></div>
    <div class="card-body">
      <?php if (empty($todaySchedule)): ?>
        <div class="empty-state" style="padding:1.5rem 0;"><div class="icon">📅</div>No classes today.</div>
      <?php else: ?>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Time</th><th>Course</th><th>Teacher</th><th>Room</th></tr></thead>
            <tbody>
            <?php foreach ($todaySchedule as $s): ?>
              <tr>
                <td><?= date('h:i A', strtotime($s['start_time'])) ?> - <?= date('h:i A', strtotime($s['end_time'])) ?></td>
                <td><?= Validator::escape($s['course_name']) ?></td>
                <td><?= Validator::escape($s['teacher_name'] ?? '—') ?></td>
                <td><?= Validator::escape($s['room_no'] ?? '—') ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card mb-0">
    <div class="card-header"><h3>Recent Notices</h3></div>
    <div class="card-body" style="padding-top:.6rem;">
      <?php if (empty($recentNotices)): ?>
        <div class="empty-state" style="padding:1.5rem 0;"><div class="icon">📭</div>No notices yet.</div>
      <?php else: foreach ($recentNotices as $n): ?>
        <div class="d-flex justify-between align-center" style="padding:.6rem 0;border-bottom:1px solid var(--border-color);">
          <div>
            <div style="font-weight:600;font-size:.85rem;"><?= Validator::escape($n['title']) ?></div>
            <div class="text-muted" style="font-size:.74rem;"><?= date('d M Y', strtotime($n['publish_date'])) ?></div>
          </div>
          <span class="badge badge-<?= $n['priority'] === 'urgent' ? 'danger' : ($n['priority'] === 'high' ? 'warning' : 'info') ?>"><?= Validator::escape($n['priority']) ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../includes/layout_end.php'; ?>
