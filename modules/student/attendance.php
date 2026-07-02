<?php
/**
 * attendance.php (Student) — View own attendance history.
 * SECURITY: student_id is always derived from the logged-in session
 * (Auth::id() -> students.user_id), never accepted from the request,
 * so a student cannot view another student's attendance.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('student');

$db = Database::connection();

$stmt = $db->prepare('SELECT id FROM students WHERE user_id = :uid');
$stmt->execute([':uid' => Auth::id()]);
$student = $stmt->fetch();
$studentId = $student['id'] ?? 0;

$countStmt = $db->prepare('SELECT COUNT(*) FROM attendance WHERE student_id = :sid');
$countStmt->execute([':sid' => $studentId]);
$totalItems = (int) $countStmt->fetchColumn();
$paginator = Paginator::fromRequest($totalItems, 20);

$stmt = $db->prepare(
    "SELECT a.attendance_date, a.status, a.remarks, co.name AS course_name
     FROM attendance a
     LEFT JOIN courses co ON co.id = a.course_id
     WHERE a.student_id = :sid
     ORDER BY a.attendance_date DESC
     LIMIT {$paginator->perPage} OFFSET {$paginator->offset}"
);
$stmt->execute([':sid' => $studentId]);
$records = $stmt->fetchAll();

// ---- Summary -----------------------------------------------------------
$summaryStmt = $db->prepare(
    "SELECT status, COUNT(*) AS cnt FROM attendance WHERE student_id = :sid GROUP BY status"
);
$summaryStmt->execute([':sid' => $studentId]);
$summary = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0];
foreach ($summaryStmt->fetchAll() as $row) {
    $summary[$row['status']] = (int) $row['cnt'];
}
$totalMarked = array_sum($summary);
$attendancePct = $totalMarked > 0 ? round($summary['present'] / $totalMarked * 100, 1) : 0;

$pageTitle = 'My Attendance';
$activePage = 'attendance';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>My Attendance</h2><div class="breadcrumb">Student / Attendance</div></div>
</div>

<div class="stat-grid" style="grid-template-columns:repeat(4,1fr);">
  <div class="stat-card"><div class="icon-box bg-tint-success">✅</div><div><div class="stat-value"><?= $summary['present'] ?></div><div class="stat-label">Present</div></div></div>
  <div class="stat-card"><div class="icon-box bg-tint-danger">❌</div><div><div class="stat-value"><?= $summary['absent'] ?></div><div class="stat-label">Absent</div></div></div>
  <div class="stat-card"><div class="icon-box bg-tint-warning">⏰</div><div><div class="stat-value"><?= $summary['late'] ?></div><div class="stat-label">Late</div></div></div>
  <div class="stat-card"><div class="icon-box bg-tint-primary">📊</div><div><div class="stat-value"><?= $attendancePct ?>%</div><div class="stat-label">Overall Rate</div></div></div>
</div>

<div class="card">
  <div class="card-body">
    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Date</th><th>Course</th><th>Status</th><th>Remarks</th></tr></thead>
        <tbody>
        <?php if (empty($records)): ?>
          <tr><td colspan="4"><div class="empty-state"><div class="icon">🗓️</div>No attendance records yet.</div></td></tr>
        <?php else: foreach ($records as $r):
            $badgeClass = ['present' => 'success', 'absent' => 'danger', 'late' => 'warning', 'excused' => 'info'][$r['status']] ?? 'neutral';
        ?>
          <tr>
            <td><?= date('d M Y (D)', strtotime($r['attendance_date'])) ?></td>
            <td><?= Validator::escape($r['course_name'] ?? 'General') ?></td>
            <td><span class="badge badge-<?= $badgeClass ?>"><?= Validator::escape($r['status']) ?></span></td>
            <td><?= Validator::escape($r['remarks'] ?? '—') ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?= $paginator->render(BASE_URL . '/modules/student/attendance.php') ?>
  </div>
</div>

<?php require __DIR__ . '/../../includes/layout_end.php'; ?>
