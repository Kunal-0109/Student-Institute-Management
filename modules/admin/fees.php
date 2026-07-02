<?php
/**
 * fees.php (Admin) — Manage fee structures and record/view payments.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();

// ---- Fee structures list -----------------------------------------------
$structures = $db->query(
    "SELECT fs.*, c.name AS class_name, c.section,
            COALESCE(SUM(fp.amount_paid), 0) AS collected,
            COUNT(DISTINCT fp.student_id) AS payers
     FROM fee_structures fs
     LEFT JOIN classes c ON c.id = fs.class_id
     LEFT JOIN fee_payments fp ON fp.fee_structure_id = fs.id
     GROUP BY fs.id
     ORDER BY fs.due_date DESC"
)->fetchAll();

// ---- Recent payments (paginated) ---------------------------------------
$search = Validator::sanitizeString($_GET['search'] ?? '');
$where = ['1=1'];
$params = [];

if ($search !== '') {
    // FIX: Use separate, unique placeholder names to prevent a PDO Fatal Error
    $where[] = '(u.full_name LIKE :search1 OR s.admission_no LIKE :search2)';
    $params[':search1'] = "%{$search}%";
    $params[':search2'] = "%{$search}%";
}
$whereSql = implode(' AND ', $where);

// Count total items
$countStmt = $db->prepare("SELECT COUNT(*) FROM fee_payments fp JOIN students s ON s.id = fp.student_id JOIN users u ON u.id = s.user_id WHERE {$whereSql}");
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();
$paginator = Paginator::fromRequest($totalItems);

// Safe integer conversion fallbacks for pagination
$limit = !empty($paginator->perPage) ? (int)$paginator->perPage : 10;
$offset = !empty($paginator->offset) ? (int)$paginator->offset : 0;

$sql = "SELECT fp.*, u.full_name, s.admission_no, fs.title AS fee_title, fs.amount AS fee_amount
        FROM fee_payments fp
        JOIN students s ON s.id = fp.student_id
        JOIN users u ON u.id = s.user_id
        JOIN fee_structures fs ON fs.id = fp.fee_structure_id
        WHERE {$whereSql}
        ORDER BY fp.id DESC
        LIMIT {$limit} OFFSET {$offset}";

$stmt = $db->prepare($sql);
$stmt->execute($params); // This will now execute perfectly without crashing
$payments = $stmt->fetchAll();

$classes = $db->query("SELECT id, name, section FROM classes ORDER BY name, section")->fetchAll();
$students = $db->query(
    "SELECT s.id, u.full_name, s.admission_no FROM students s JOIN users u ON u.id = s.user_id ORDER BY u.full_name"
)->fetchAll();

$pageTitle = 'Fee Management';
$activePage = 'fees';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Fee Management</h2><div class="breadcrumb">Admin / Fees</div></div>
  <div class="d-flex gap-sm">
    <button class="btn btn-outline" id="addStructureBtn">+ Fee Structure</button>
    <button class="btn btn-primary" id="recordPaymentBtn">+ Record Payment</button>
  </div>
</div>

<div class="card mb-0" style="margin-bottom:1.4rem;">
  <div class="card-header"><h3>Fee Structures</h3></div>
  <div class="card-body">
    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Title</th><th>Class</th><th>Amount</th><th>Due Date</th><th>Collected</th><th>Payers</th></tr></thead>
        <tbody>
        <?php if (empty($structures)): ?>
          <tr><td colspan="6"><div class="empty-state"><div class="icon">💰</div>No fee structures defined yet.</div></td></tr>
        <?php else: foreach ($structures as $s): ?>
          <tr>
            <td><strong><?= Validator::escape($s['title']) ?></strong></td>
            <td><?= $s['class_name'] ? Validator::escape($s['class_name'] . ($s['section'] ? ' - ' . $s['section'] : '')) : 'All Classes' ?></td>
            <td>₹<?= number_format((float) $s['amount'], 2) ?></td>
            <td><?= $s['due_date'] ? date('d M Y', strtotime($s['due_date'])) : '—' ?></td>
            <td>₹<?= number_format((float) $s['collected'], 2) ?></td>
            <td><?= (int) $s['payers'] ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3>Payment Records</h3></div>
  <div class="card-body">
    <div class="table-toolbar">
      <form class="table-filters" method="GET" id="filterForm">
        <input type="text" name="search" class="form-control" placeholder="Search student name or admission no..." value="<?= Validator::escape($search) ?>" id="searchInput">
        <button type="submit" class="btn btn-outline btn-sm">Search</button>
      </form>
      <div class="text-muted" style="font-size:.8rem;"><?= $totalItems ?> payment(s)</div>
    </div>

    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Student</th><th>Fee</th><th>Amount Paid</th><th>Method</th><th>Date</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (empty($payments)): ?>
          <tr><td colspan="6"><div class="empty-state"><div class="icon">🧾</div>No payment records found.</div></td></tr>
        <?php else: foreach ($payments as $p):
            $badgeClass = ['paid' => 'success', 'partial' => 'warning', 'pending' => 'neutral', 'overdue' => 'danger'][$p['status']] ?? 'neutral';
        ?>
          <tr>
            <td><?= Validator::escape($p['full_name']) ?><div class="text-muted" style="font-size:.74rem;"><?= Validator::escape($p['admission_no']) ?></div></td>
            <td><?= Validator::escape($p['fee_title']) ?></td>
            <td>₹<?= number_format((float) $p['amount_paid'], 2) ?> <span class="text-muted">/ ₹<?= number_format((float) $p['fee_amount'], 2) ?></span></td>
            <td><?= Validator::escape(str_replace('_', ' ', $p['payment_method'])) ?></td>
            <td><?= $p['payment_date'] ? date('d M Y', strtotime($p['payment_date'])) : '—' ?></td>
            <td><span class="badge badge-<?= $badgeClass ?>"><?= Validator::escape($p['status']) ?></span></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?= $paginator->render(BASE_URL . '/modules/admin/fees.php?search=' . urlencode($search)) ?>
  </div>
</div>

<div class="modal-backdrop-custom" id="structureModal">
  <div class="modal-box">
    <div class="modal-header"><h3>New Fee Structure</h3><button class="modal-close" data-modal-close>&times;</button></div>
    <form id="structureForm">
      <div class="modal-body">
        <?= Csrf::field() ?>
        <div class="form-group">
          <label class="form-label">Title <span class="req">*</span></label>
          <input type="text" name="title" class="form-control" required maxlength="100" placeholder="e.g. Tuition Fee - Term 2">
          <div class="form-error"></div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Amount <span class="req">*</span></label>
            <input type="number" step="0.01" min="0" name="amount" class="form-control" required>
            <div class="form-error"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Class</label>
            <select name="class_id" class="form-control">
              <option value="">All Classes</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= Validator::escape($c['name'] . ($c['section'] ? ' - ' . $c['section'] : '')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Academic Year <span class="req">*</span></label>
            <input type="text" name="academic_year" class="form-control" required maxlength="20" value="2025-2026">
            <div class="form-error"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Save Structure</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-backdrop-custom" id="paymentModal">
  <div class="modal-box">
    <div class="modal-header"><h3>Record Payment</h3><button class="modal-close" data-modal-close>&times;</button></div>
    <form id="paymentForm">
      <div class="modal-body">
        <?= Csrf::field() ?>
        <div class="form-group">
          <label class="form-label">Student <span class="req">*</span></label>
          <select name="student_id" class="form-control" required placeholder="Select Student">
            <option value="">Select Student</option>
            <?php foreach ($students as $s): ?>
              <option value="<?= (int) $s['id'] ?>"><?= Validator::escape($s['full_name']) ?> </option>
            <?php endforeach; ?>
          </select>
          <div class="form-error"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Fee Structure <span class="req">*</span></label>
          <select name="fee_structure_id" class="form-control" required>
            <option value="">Select Fee</option>
            <?php foreach ($structures as $s): ?>
              <option value="<?= (int) $s['id'] ?>"><?= Validator::escape($s['title']) ?> (₹<?= number_format((float) $s['amount'], 2) ?>)</option>
            <?php endforeach; ?>
          </select>
          <div class="form-error"></div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Amount Paid <span class="req">*</span></label>
            <input type="number" step="0.01" min="0.01" name="amount_paid" class="form-control" required>
            <div class="form-error"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Payment Date</label>
            <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Payment Method</label>
            <select name="payment_method" class="form-control">
              <option value="cash">Cash</option>
              <option value="card">Card</option>
              <option value="bank_transfer">Bank Transfer</option>
              <option value="online">Online</option>
              <option value="cheque">Cheque</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
              <option value="paid">Paid</option>
              <option value="partial">Partial</option>
              <option value="pending">Pending</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Transaction Reference</label>
          <input type="text" name="transaction_ref" class="form-control" maxlength="100">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Save Payment</button>
      </div>
    </form>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
document.getElementById('addStructureBtn').addEventListener('click', () => Modal.open('structureModal'));
document.getElementById('recordPaymentBtn').addEventListener('click', () => Modal.open('paymentModal'));

function bindFormSubmit(formId, modalId, endpoint) {
  document.getElementById(formId).addEventListener('submit', async (e) => {
    e.preventDefault();
    document.querySelectorAll(`#${formId} .form-error`).forEach(el => el.style.display = 'none');
    document.querySelectorAll(`#${formId} .form-control`).forEach(el => el.classList.remove('is-invalid'));
    const submitBtn = e.target.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    const res = await Http.post(endpoint, new FormData(e.target), true);
    if (res.success) {
      Toast.success(res.message);
      Modal.close(modalId);
      setTimeout(() => location.reload(), 700);
    } else {
      Toast.error(res.message);
      if (res.errors) Object.entries(res.errors).forEach(([field, msg]) => {
        const input = document.querySelector(`#${formId} [name="${field}"]`);
        if (input) { input.classList.add('is-invalid'); const e2 = input.parentElement.querySelector('.form-error'); if (e2) { e2.textContent = msg; e2.style.display = 'block'; } }
      });
    }
    submitBtn.disabled = false;
  });
}
bindFormSubmit('structureForm', 'structureModal', 'fees_action.php?action=create_structure');
bindFormSubmit('paymentForm', 'paymentModal', 'fees_action.php?action=record_payment');

document.getElementById('searchInput').addEventListener('input', debounce(() => document.getElementById('filterForm').submit(), 500));
JS;
require __DIR__ . '/../../includes/layout_end.php';