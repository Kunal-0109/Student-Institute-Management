<?php
/**
 * dashboard.php (Teacher) — Overview of the teacher's assigned classes,
 * today's schedule, pending attendance, and recent notices.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('teacher');

$db = Database::connection();

$stmt = $db->prepare('SELECT id FROM teachers WHERE user_id = :uid');
$stmt->execute([':uid' => Auth::id()]);
$teacher = $stmt->fetch();
$teacherId = $teacher['id'] ?? 0;

// ---- Classes this teacher is responsible for (as class teacher OR course instructor) ----
$stmt = $db->prepare(
    "SELECT DISTINCT c.id, c.name, c.section, (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) AS student_count
     FROM classes c
     LEFT JOIN class_courses cc ON cc.class_id = c.id
     WHERE c.class_teacher_id = :tid1 OR cc.teacher_id = :tid2
     ORDER BY c.name"
);
$stmt->execute([':tid1' => $teacherId, ':tid2' => $teacherId]);
$myClasses = $stmt->fetchAll();

$totalStudents = 0;
foreach ($myClasses as $c) {
    $totalStudents += (int) $c['student_count'];
}

// ---- Today's schedule -----------------------------------------------------
$today = date('l'); // e.g. "Monday"
$stmt = $db->prepare(
    "SELECT tt.*, c.name AS class_name, c.section, co.name AS course_name
     FROM timetables tt
     JOIN classes c ON c.id = tt.class_id
     JOIN courses co ON co.id = tt.course_id
     WHERE tt.teacher_id = :tid AND tt.day_of_week = :day
     ORDER BY tt.start_time"
);
$stmt->execute([':tid' => $teacherId, ':day' => $today]);
$todaySchedule = $stmt->fetchAll();

// ---- Courses taught count --------------------------------------------------
$stmt = $db->prepare('SELECT COUNT(DISTINCT course_id) FROM class_courses WHERE teacher_id = :tid');
$stmt->execute([':tid' => $teacherId]);
$courseCount = (int) $stmt->fetchColumn();

// ---- Recent notices for teachers ------------------------------------------
$recentNotices = $db->query(
    "SELECT title, priority, publish_date FROM notices WHERE audience IN ('all','teacher') ORDER BY publish_date DESC, id DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Teacher Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div>
    <h2>Welcome back, <?= Validator::escape(explode(' ', (string) Auth::name())[0]) ?> 👋</h2>
    <div class="breadcrumb">Here's your teaching overview for today.</div>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="icon-box bg-tint-primary">🏫</div>
    <div><div class="stat-value"><?= count($myClasses) ?></div><div class="stat-label">My Classes</div></div>
  </div>
  <div class="stat-card">
    <div class="icon-box bg-tint-success">🎓</div>
    <div><div class="stat-value"><?= $totalStudents ?></div><div class="stat-label">Total Students</div></div>
  </div>
  <div class="stat-card">
    <div class="icon-box bg-tint-warning">📘</div>
    <div><div class="stat-value"><?= $courseCount ?></div><div class="stat-label">Courses Taught</div></div>
  </div>
  <div class="stat-card">
    <div class="icon-box bg-tint-danger">📅</div>
    <div><div class="stat-value"><?= count($todaySchedule) ?></div><div class="stat-label">Classes Today</div></div>
  </div>
</div>

<div class="form-row" style="grid-template-columns: 1.3fr 1fr; align-items:start;">
  <div class="card mb-0">
    <div class="card-header"><h3>Today's Schedule (<?= $today ?>)</h3></div>
    <div class="card-body">
      <?php if (empty($todaySchedule)): ?>
        <div class="empty-state" style="padding:1.5rem 0;"><div class="icon">📅</div>No classes scheduled for today.</div>
      <?php else: ?>
        <div class="table-wrapper">
          <table class="data-table">
            <thead><tr><th>Time</th><th>Course</th><th>Class</th><th>Room</th></tr></thead>
            <tbody>
            <?php foreach ($todaySchedule as $s): ?>
              <tr>
                <td><?= date('h:i A', strtotime($s['start_time'])) ?> - <?= date('h:i A', strtotime($s['end_time'])) ?></td>
                <td><?= Validator::escape($s['course_name']) ?></td>
                <td><?= Validator::escape($s['class_name'] . ($s['section'] ? ' - ' . $s['section'] : '')) ?></td>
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
    <div class="card-header"><h3>My Classes</h3></div>
    <div class="card-body" style="padding-top:.6rem;">
      <?php if (empty($myClasses)): ?>
        <div class="empty-state" style="padding:1.5rem 0;"><div class="icon">🏫</div>No classes assigned yet.</div>
      <?php else: foreach ($myClasses as $c): ?>
        <div class="d-flex justify-between align-center" style="padding:.6rem 0;border-bottom:1px solid var(--border-color);">
          <span style="font-weight:600;font-size:.85rem;"><?= Validator::escape($c['name'] . ($c['section'] ? ' - ' . $c['section'] : '')) ?></span>
          <span class="badge badge-info"><?= (int) $c['student_count'] ?> students</span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<div class="card mt-1">
  <div class="card-header"><h3>Recent Notices</h3></div>
  <div class="card-body">
    <?php if (empty($recentNotices)): ?>
      <div class="empty-state"><div class="icon">📢</div>No notices yet.</div>
    <?php else: ?>
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Title</th><th>Priority</th><th>Date</th></tr></thead>
          <tbody>
          <?php foreach ($recentNotices as $n): ?>
            <tr>
              <td><?= Validator::escape($n['title']) ?></td>
              <td><span class="badge badge-<?= $n['priority'] === 'urgent' ? 'danger' : ($n['priority'] === 'high' ? 'warning' : 'info') ?>"><?= Validator::escape($n['priority']) ?></span></td>
              <td><?= date('d M Y', strtotime($n['publish_date'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../../includes/layout_end.php'; ?>
