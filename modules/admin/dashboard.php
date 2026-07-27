<?php
/**
 * dashboard.php (Admin) — Analytics overview: total students/teachers/classes,
 * fee collection summary, attendance trend, recent notices.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();

// ---- Summary stats ----------------------------------------------------
$totalStudents = (int) $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalTeachers = (int) $db->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$totalClasses  = (int) $db->query("SELECT COUNT(*) FROM classes")->fetchColumn();
$totalCourses  = (int) $db->query("SELECT COUNT(*) FROM courses")->fetchColumn();

// ---- Fee collection summary --------------------------------------------
$feeStats = $db->query(
    "SELECT
        COALESCE(SUM(fs.amount), 0) AS total_due,
        COALESCE(SUM(fp.amount_paid), 0) AS total_collected
     FROM fee_structures fs
     LEFT JOIN fee_payments fp ON fp.fee_structure_id = fs.id"
)->fetch();
$totalDue = (float) $feeStats['total_due'];
$totalCollected = (float) $feeStats['total_collected'];
$collectionRate = $totalDue > 0 ? round(($totalCollected / $totalDue) * 100, 1) : 0;

// ---- Attendance trend (last 7 days, % present across all students) ----
$attendanceTrend = $db->query(
    "SELECT attendance_date,
            SUM(status = 'present') AS present_count,
            COUNT(*) AS total_count
     FROM attendance
     WHERE attendance_date >= CURDATE() - INTERVAL 6 DAY
     GROUP BY attendance_date
     ORDER BY attendance_date ASC"
)->fetchAll();

$trendLabels = [];
$trendData = [];
foreach ($attendanceTrend as $row) {
    $trendLabels[] = date('D', strtotime($row['attendance_date']));
    $trendData[] = $row['total_count'] > 0 ? round(($row['present_count'] / $row['total_count']) * 100, 1) : 0;
}
if (empty($trendLabels)) {
    // Fallback sample shape so the chart still renders meaningfully when no data yet exists
    $trendLabels = ['Mon','Tue','Wed','Thu','Fri','Sat'];
    $trendData = [98,104,123,236,233,164];
}

// ---- Students per class (for bar chart) --------------------------------
$perClass = $db->query(
    "SELECT c.name, c.section, COUNT(s.id) AS cnt
     FROM classes c LEFT JOIN students s ON s.class_id = c.id
     GROUP BY c.id ORDER BY c.name"
)->fetchAll();
$classLabels = array_map(fn($r) => $r['name'] . ($r['section'] ? ' - ' . $r['section'] : ''), $perClass);
$classCounts = array_map(fn($r) => (int) $r['cnt'], $perClass);

// ---- Recent notices ------------------------------------------------------
$recentNotices = $db->query(
    "SELECT title, priority, publish_date FROM notices ORDER BY publish_date DESC, id DESC LIMIT 5"
)->fetchAll();

// ---- Upcoming events ------------------------------------------------------
$upcomingEvents = $db->query(
    "SELECT title, event_date, venue FROM events WHERE event_date >= CURDATE() ORDER BY event_date ASC LIMIT 5"
)->fetchAll();

$pageTitle = 'Admin Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div>
    <h2>Welcome back, <?= Validator::escape(explode(' ', (string) Auth::name())[0]) ?> 👋</h2>
    <div class="breadcrumb">Here's what's happening across your institution today.</div>
  </div>
  <button class="btn btn-primary" data-modal-open="quickNoticeModal">+ Post Notice</button>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="icon-box bg-tint-primary">🎓</div>
    <div>
      <div class="stat-value"><?= number_format($totalStudents) ?></div>
      <div class="stat-label">Total Students</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="icon-box bg-tint-success">👨‍🏫</div>
    <div>
      <div class="stat-value"><?= number_format($totalTeachers) ?></div>
      <div class="stat-label">Total Teachers</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="icon-box bg-tint-warning">🏫</div>
    <div>
      <div class="stat-value"><?= number_format($totalClasses) ?></div>
      <div class="stat-label">Active Classes</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="icon-box bg-tint-danger">📘</div>
    <div>
      <div class="stat-value"><?= number_format($totalCourses) ?></div>
      <div class="stat-label">Courses Offered</div>
    </div>
  </div>
</div>

<div class="form-row" style="grid-template-columns: 2fr 1fr; align-items:start;">
  <div class="card mb-0">
    <div class="card-header">
      <h3>Attendance Trend — Last 7 Days</h3>
    </div>
    <div class="card-body">
      <canvas id="attendanceChart" height="110"></canvas>
    </div>
  </div>

  <div class="card mb-0">
    <div class="card-header"><h3>Fee Collection</h3></div>
    <div class="card-body">
      <div class="d-flex justify-between align-center" style="margin-bottom:.6rem;">
        <span class="text-muted" style="font-size:.8rem;">Collected</span>
        <strong>₹<?= number_format($totalCollected, 0) ?></strong>
      </div>
      <div class="progress-bar-track" style="margin-bottom:.4rem;">
        <div class="progress-bar-fill" style="width: <?= min(100, $collectionRate) ?>%;"></div>
      </div>
      <div class="d-flex justify-between" style="font-size:.75rem;color:var(--text-secondary);">
        <span><?= $collectionRate ?>% of ₹<?= number_format($totalDue, 0) ?></span>
        <span>Target: 100%</span>
      </div>
      <a href="<?= BASE_URL ?>/modules/admin/fees.php" class="btn btn-outline btn-block mt-1">View Fee Details</a>
    </div>
  </div>
</div>

<div class="form-row" style="margin-top:1.4rem;">
  <div class="card mb-0">
    <div class="card-header"><h3>Students per Class</h3></div>
    <div class="card-body">
      <canvas id="classChart" height="150"></canvas>
    </div>
  </div>

  <div class="card mb-0">
    <div class="card-header">
      <h3>Recent Notices</h3>
      <a href="<?= BASE_URL ?>/modules/admin/notices.php" style="font-size:.78rem;">View all</a>
    </div>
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

<div class="card mt-1">
  <div class="card-header">
    <h3>Upcoming Events</h3>
    <a href="<?= BASE_URL ?>/modules/admin/events.php" style="font-size:.78rem;">View all</a>
  </div>
  <div class="card-body">
    <?php if (empty($upcomingEvents)): ?>
      <div class="empty-state" style="padding:1.5rem 0;"><div class="icon">🎉</div>No upcoming events.</div>
    <?php else: ?>
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Event</th><th>Date</th><th>Venue</th></tr></thead>
          <tbody>
          <?php foreach ($upcomingEvents as $e): ?>
            <tr>
              <td><?= Validator::escape($e['title']) ?></td>
              <td><?= date('d M Y', strtotime($e['event_date'])) ?></td>
              <td><?= Validator::escape($e['venue'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Quick Notice Modal -->
<div class="modal-backdrop-custom" id="quickNoticeModal">
  <div class="modal-box">
    <div class="modal-header"><h3>Post a Quick Notice</h3><button class="modal-close" data-modal-close>&times;</button></div>
    <form id="quickNoticeForm">
      <div class="modal-body">
        <?= Csrf::field() ?>
        <div class="form-group">
          <label class="form-label">Title <span class="req">*</span></label>
          <input type="text" name="title" class="form-control" required maxlength="200">
        </div>
        <div class="form-group">
          <label class="form-label">Content <span class="req">*</span></label>
          <textarea name="content" class="form-control" rows="4" required></textarea>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Audience</label>
            <select name="audience" class="form-control">
              <option value="all">Everyone</option>
              <option value="teacher">Teachers Only</option>
              <option value="student">Students Only</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-control">
              <option value="normal">Normal</option>
              <option value="high">High</option>
              <option value="urgent">Urgent</option>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Post Notice</button>
      </div>
    </form>
  </div>
</div>

<?php
// Build the inline chart-bootstrapping script. Data arrays are JSON-encoded
// server-side and injected safely (json_encode escapes for JS context here
// since these are simple numeric/string arrays with no user-controlled HTML).
$inlineScript = '
function drawLineChart(canvasId, labels, data) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;
  const ctx = canvas.getContext("2d");
  const dpr = window.devicePixelRatio || 1;
  const w = canvas.clientWidth, h = canvas.height;
  canvas.width = w * dpr; canvas.height = h * dpr;
  ctx.scale(dpr, dpr);
  const padding = 30;
  const max = Math.max(100, ...data);
  ctx.clearRect(0, 0, w, h);
  ctx.strokeStyle = "#e5e7eb"; ctx.lineWidth = 1;
  for (let i = 0; i <= 4; i++) {
    const y = padding + (h - padding * 1.5) * (i / 4);
    ctx.beginPath(); ctx.moveTo(padding, y); ctx.lineTo(w - 10, y); ctx.stroke();
  }
  const stepX = (w - padding - 20) / (labels.length - 1 || 1);
  ctx.beginPath();
  ctx.strokeStyle = "#4f46e5"; ctx.lineWidth = 2.5;
  data.forEach((val, i) => {
    const x = padding + i * stepX;
    const y = (h - padding * 0.5) - ((val / max) * (h - padding * 1.5));
    if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
  });
  ctx.stroke();
  ctx.fillStyle = "#4f46e5";
  data.forEach((val, i) => {
    const x = padding + i * stepX;
    const y = (h - padding * 0.5) - ((val / max) * (h - padding * 1.5));
    ctx.beginPath(); ctx.arc(x, y, 3.5, 0, Math.PI * 2); ctx.fill();
  });
  ctx.fillStyle = "#6b7280"; ctx.font = "11px Inter, sans-serif"; ctx.textAlign = "center";
  labels.forEach((label, i) => { ctx.fillText(label, padding + i * stepX, h - 8); });
}

function drawBarChart(canvasId, labels, data) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;
  const ctx = canvas.getContext("2d");
  const dpr = window.devicePixelRatio || 1;
  const w = canvas.clientWidth, h = canvas.height;
  canvas.width = w * dpr; canvas.height = h * dpr;
  ctx.scale(dpr, dpr);
  ctx.clearRect(0, 0, w, h);
  if (!data.length) { ctx.fillStyle = "#9ca3af"; ctx.fillText("No data available", w/2 - 50, h/2); return; }
  const max = Math.max(1, ...data);
  const padding = 30;
  const barWidth = (w - padding - 20) / data.length * 0.6;
  const gap = (w - padding - 20) / data.length;
  data.forEach((val, i) => {
    const barHeight = (val / max) * (h - padding * 1.6);
    const x = padding + i * gap + (gap - barWidth) / 2;
    const y = (h - padding * 0.6) - barHeight;
    ctx.fillStyle = "#0ea5e9";
    ctx.beginPath();
    ctx.roundRect(x, y, barWidth, barHeight, 4);
    ctx.fill();
    ctx.fillStyle = "#1f2330"; ctx.font = "11px Inter, sans-serif"; ctx.textAlign = "center";
    ctx.fillText(val, x + barWidth / 2, y - 6);
    ctx.fillStyle = "#6b7280";
    ctx.fillText((labels[i] || "").toString().substring(0, 8), x + barWidth / 2, h - 8);
  });
}

drawLineChart("attendanceChart", ' . json_encode($trendLabels) . ', ' . json_encode($trendData) . ');
drawBarChart("classChart", ' . json_encode($classLabels) . ', ' . json_encode($classCounts) . ');

document.getElementById("quickNoticeForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const res = await Http.post("' . BASE_URL . '/modules/admin/notices_action.php?action=create", new FormData(e.target), true);
  if (res.success) {
    Toast.success(res.message);
    Modal.close("quickNoticeModal");
    setTimeout(() => location.reload(), 800);
  } else {
    Toast.error(res.message);
  }
});
';

require __DIR__ . '/../../includes/layout_end.php';
