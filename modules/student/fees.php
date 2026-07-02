<?php
/**
 * fees.php (Student) — View own fee structures and payment history.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('student');

$db = Database::connection();

$stmt = $db->prepare('SELECT id, class_id FROM students WHERE user_id = :uid');
$stmt->execute([':uid' => Auth::id()]);
$student = $stmt->fetch();
$studentId = $student['id'] ?? 0;
$classId = $student['class_id'] ?? null;

// ---- Applicable fee structures with payment status -------------------------
$stmt = $db->prepare(
    "SELECT fs.id, fs.title, fs.amount, fs.due_date,
            COALESCE(SUM(fp.amount_paid), 0) AS paid
     FROM fee_structures fs
     LEFT JOIN fee_payments fp ON fp.fee_structure_id = fs.id AND fp.student_id = :sid
     WHERE fs.class_id = :cid OR fs.class_id IS NULL
     GROUP BY fs.id
     ORDER BY fs.due_date"
);
$stmt->execute([':sid' => $studentId, ':cid' => $classId]);
$structures = $stmt->fetchAll();

$totalDue = 0;
$totalPaid = 0;
foreach ($structures as $s) {
    $totalDue += (float) $s['amount'];
    $totalPaid += (float) $s['paid'];
}

// ---- Payment history -----------------------------------------------------
$stmt = $db->prepare(
    "SELECT fp.*, fs.title AS fee_title FROM fee_payments fp
     JOIN fee_structures fs ON fs.id = fp.fee_structure_id
     WHERE fp.student_id = :sid ORDER BY fp.payment_date DESC"
);
$stmt->execute([':sid' => $studentId]);
$payments = $stmt->fetchAll();

$pageTitle = 'My Fees';
$activePage = 'fees';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>My Fees</h2><div class="breadcrumb">Student / Fees</div></div>
</div>

<div class="stat-grid" style="grid-template-columns:repeat(3,1fr);">
  <div class="stat-card"><div class="icon-box bg-tint-primary">💰</div><div><div class="stat-value">₹<?= number_format($totalDue, 0) ?></div><div class="stat-label">Total Due</div></div></div>
  <div class="stat-card"><div class="icon-box bg-tint-success">✅</div><div><div class="stat-value">₹<?= number_format($totalPaid, 0) ?></div><div class="stat-label">Total Paid</div></div></div>
  <div class="stat-card"><div class="icon-box bg-tint-danger">⏳</div><div><div class="stat-value">₹<?= number_format(max(0, $totalDue - $totalPaid), 0) ?></div><div class="stat-label">Outstanding</div></div></div>
</div>

<div class="card mb-0" style="margin-bottom:1.4rem;">
  <div class="card-header"><h3>Fee Structure</h3></div>
  <div class="card-body">
    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Title</th><th>Amount</th><th>Paid</th><th>Due Date</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (empty($structures)): ?>
          <tr><td colspan="5"><div class="empty-state"><div class="icon">💰</div>No fee structures assigned yet.</div></td></tr>
        <?php else: foreach ($structures as $s):
            $remaining = (float) $s['amount'] - (float) $s['paid'];
            $status = $remaining <= 0 ? 'paid' : ((float) $s['paid'] > 0 ? 'partial' : 'pending');
            $badgeClass = ['paid' => 'success', 'partial' => 'warning', 'pending' => 'danger'][$status];
        ?>
          <tr>
            <td><?= Validator::escape($s['title']) ?></td>
            <td>₹<?= number_format((float) $s['amount'], 2) ?></td>
            <td>₹<?= number_format((float) $s['paid'], 2) ?></td>
            <td><?= $s['due_date'] ? date('d M Y', strtotime($s['due_date'])) : '—' ?></td>
            <td><span class="badge badge-<?= $badgeClass ?>"><?= $status ?></span></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3>Payment History</h3></div>
  <div class="card-body">
    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Fee</th><th>Amount Paid</th><th>Date</th><th>Method</th><th>Reference</th></tr></thead>
        <tbody>
        <?php if (empty($payments)): ?>
          <tr><td colspan="5"><div class="empty-state"><div class="icon">🧾</div>No payments recorded yet.</div></td></tr>
        <?php else: foreach ($payments as $p): ?>
          <tr>
            <td><?= Validator::escape($p['fee_title']) ?></td>
            <td>₹<?= number_format((float) $p['amount_paid'], 2) ?></td>
            <td><?= $p['payment_date'] ? date('d M Y', strtotime($p['payment_date'])) : '—' ?></td>
            <td><?= Validator::escape(str_replace('_', ' ', $p['payment_method'])) ?></td>
            <td><?= Validator::escape($p['transaction_ref'] ?? '—') ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../includes/layout_end.php'; ?>
