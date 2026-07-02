<?php
/**
 * reports.php (Admin) — Report generation hub. Provides on-screen summary
 * reports plus CSV export links for offline analysis (Excel/Sheets friendly).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();

// ---- Class-wise performance summary -------------------------------------
$classPerformance = $db->query(
    "SELECT c.name, c.section,
            COUNT(DISTINCT s.id) AS total_students,
            ROUND(AVG(m.marks_obtained / m.max_marks * 100), 1) AS avg_percentage
     FROM classes c
     LEFT JOIN students s ON s.class_id = c.id
     LEFT JOIN marks m ON m.student_id = s.id
     GROUP BY c.id
     ORDER BY c.name"
)->fetchAll();

// ---- Attendance summary (last 30 days) per class -------------------------
$attendanceSummary = $db->query(
    "SELECT c.name, c.section,
            ROUND(SUM(a.status='present') / COUNT(a.id) * 100, 1) AS attendance_rate
     FROM classes c
     LEFT JOIN attendance a ON a.class_id = c.id AND a.attendance_date >= CURDATE() - INTERVAL 30 DAY
     GROUP BY c.id
     ORDER BY c.name"
)->fetchAll();

// ---- Fee collection summary ------------------------------------------------
$feeSummary = $db->query(
    "SELECT c.name, c.section,
            COALESCE(SUM(fs.amount), 0) AS total_due,
            COALESCE((SELECT SUM(fp2.amount_paid) FROM fee_payments fp2
                      JOIN students s2 ON s2.id = fp2.student_id WHERE s2.class_id = c.id), 0) AS total_collected
     FROM classes c
     LEFT JOIN fee_structures fs ON fs.class_id = c.id
     GROUP BY c.id
     ORDER BY c.name"
)->fetchAll();

$pageTitle = 'Reports';
$activePage = 'reports';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Reports</h2><div class="breadcrumb">Admin / Reports</div></div>
</div>

<div class="form-row" style="grid-template-columns: repeat(3, 1fr);">
  <div class="card mb-0">
    <div class="card-header"><h3>Student Report</h3></div>
    <div class="card-body">
      <p class="text-muted" style="font-size:.85rem;">Complete list of students with class, contact, and guardian details.</p>
      <a href="<?= BASE_URL ?>/modules/admin/reports_export.php?type=students" class="btn btn-outline btn-block">⬇ Export CSV</a>
    </div>
  </div>
  <div class="card mb-0">
    <div class="card-header"><h3>Attendance Report</h3></div>
    <div class="card-body">
      <p class="text-muted" style="font-size:.85rem;">Attendance records for the last 30 days across all classes.</p>
      <a href="<?= BASE_URL ?>/modules/admin/reports_export.php?type=attendance" class="btn btn-outline btn-block">⬇ Export CSV</a>
    </div>
  </div>
  <div class="card mb-0">
    <div class="card-header"><h3>Fee Report</h3></div>
    <div class="card-body">
      <p class="text-muted" style="font-size:.85rem;">All fee payments with student, amount, and status.</p>
      <a href="<?= BASE_URL ?>/modules/admin/reports_export.php?type=fees" class="btn btn-outline btn-block">⬇ Export CSV</a>
    </div>
  </div>
</div>

<div class="form-row" style="margin-top:1.4rem;">
  <div class="card mb-0">
    <div class="card-header"><h3>Class-wise Academic Performance</h3></div>
    <div class="card-body">
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Class</th><th>Students</th><th>Avg %</th></tr></thead>
          <tbody>
          <?php foreach ($classPerformance as $c): ?>
            <tr>
              <td><?= Validator::escape($c['name'] . ($c['section'] ? ' - ' . $c['section'] : '')) ?></td>
              <td><?= (int) $c['total_students'] ?></td>
              <td><?= $c['avg_percentage'] !== null ? $c['avg_percentage'] . '%' : '—' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card mb-0">
    <div class="card-header"><h3>Class-wise Attendance Rate (30 days)</h3></div>
    <div class="card-body">
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Class</th><th>Attendance Rate</th></tr></thead>
          <tbody>
          <?php foreach ($attendanceSummary as $a): ?>
            <tr>
              <td><?= Validator::escape($a['name'] . ($a['section'] ? ' - ' . $a['section'] : '')) ?></td>
              <td>
                <?php if ($a['attendance_rate'] !== null): ?>
                  <div class="d-flex align-center gap-sm">
                    <div class="progress-bar-track" style="width:100px;"><div class="progress-bar-fill" style="width:<?= $a['attendance_rate'] ?>%;"></div></div>
                    <span><?= $a['attendance_rate'] ?>%</span>
                  </div>
                <?php else: ?>—<?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="card mt-1">
  <div class="card-header"><h3>Class-wise Fee Collection</h3></div>
  <div class="card-body">
    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Class</th><th>Total Due</th><th>Collected</th><th>Outstanding</th><th>Rate</th></tr></thead>
        <tbody>
        <?php foreach ($feeSummary as $f):
            $due = (float) $f['total_due']; $collected = (float) $f['total_collected'];
            $rate = $due > 0 ? round($collected / $due * 100, 1) : 0;
        ?>
          <tr>
            <td><?= Validator::escape($f['name'] . ($f['section'] ? ' - ' . $f['section'] : '')) ?></td>
            <td>₹<?= number_format($due, 2) ?></td>
            <td>₹<?= number_format($collected, 2) ?></td>
            <td>₹<?= number_format(max(0, $due - $collected), 2) ?></td>
            <td><?= $rate ?>%</td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../includes/layout_end.php'; ?>
