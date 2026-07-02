<?php
/**
 * timetable.php (Teacher) — View this teacher's own weekly schedule.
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
    "SELECT tt.*, c.name AS class_name, c.section, co.name AS course_name
     FROM timetables tt
     JOIN classes c ON c.id = tt.class_id
     JOIN courses co ON co.id = tt.course_id
     WHERE tt.teacher_id = :tid
     ORDER BY tt.day_of_week, tt.start_time"
);
$stmt->execute([':tid' => $teacherId]);
$entries = $stmt->fetchAll();

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$grouped = array_fill_keys($days, []);
foreach ($entries as $e) {
    $grouped[$e['day_of_week']][] = $e;
}

$pageTitle = 'My Timetable';
$activePage = 'timetable';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>My Timetable</h2><div class="breadcrumb">Teacher / Timetable</div></div>
</div>

<div class="card">
  <div class="card-body">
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
                <div style="padding:.5rem .7rem;background:var(--bg-body);border-radius:8px;margin-bottom:.4rem;">
                  <strong><?= Validator::escape($e['course_name']) ?></strong>
                  <span class="text-muted" style="font-size:.78rem;"> · <?= date('h:i A', strtotime($e['start_time'])) ?> - <?= date('h:i A', strtotime($e['end_time'])) ?> · <?= Validator::escape($e['class_name'] . ($e['section'] ? ' - ' . $e['section'] : '')) ?> · Room <?= Validator::escape($e['room_no'] ?? '—') ?></span>
                </div>
              <?php endforeach; endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../includes/layout_end.php'; ?>
