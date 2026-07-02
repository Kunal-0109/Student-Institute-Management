<?php
/**
 * timetable.php (Student) — View own class's weekly timetable.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('student');

$db = Database::connection();

$stmt = $db->prepare('SELECT class_id FROM students WHERE user_id = :uid');
$stmt->execute([':uid' => Auth::id()]);
$student = $stmt->fetch();
$classId = $student['class_id'] ?? null;

$entries = [];
if ($classId) {
    $stmt = $db->prepare(
        "SELECT tt.*, co.name AS course_name, u.full_name AS teacher_name
         FROM timetables tt
         JOIN courses co ON co.id = tt.course_id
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

$pageTitle = 'My Timetable';
$activePage = 'timetable';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>My Timetable</h2><div class="breadcrumb">Student / Timetable</div></div>
</div>

<div class="card">
  <div class="card-body">
    <?php if (!$classId): ?>
      <div class="empty-state"><div class="icon">⏰</div>You are not currently assigned to a class.</div>
    <?php else: ?>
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
                    <span class="text-muted" style="font-size:.78rem;"> · <?= date('h:i A', strtotime($e['start_time'])) ?> - <?= date('h:i A', strtotime($e['end_time'])) ?> · <?= Validator::escape($e['teacher_name'] ?? 'TBA') ?> · Room <?= Validator::escape($e['room_no'] ?? '—') ?></span>
                  </div>
                <?php endforeach; endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../../includes/layout_end.php'; ?>
