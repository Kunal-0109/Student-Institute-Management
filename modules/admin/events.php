<?php
/**
 * events.php (Admin) — Create, view, and delete school events.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();

$countStmt = $db->query("SELECT COUNT(*) FROM events");
$totalItems = (int) $countStmt->fetchColumn();
$paginator = Paginator::fromRequest($totalItems);

$stmt = $db->prepare(
    "SELECT e.*, u.full_name AS created_by_name
     FROM events e LEFT JOIN users u ON u.id = e.created_by
     ORDER BY e.event_date DESC, e.id DESC
     LIMIT {$paginator->perPage} OFFSET {$paginator->offset}"
);
$stmt->execute();
$events = $stmt->fetchAll();

$pageTitle = 'Event Management';
$activePage = 'events';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Event Management</h2><div class="breadcrumb">Admin / Events</div></div>
  <button class="btn btn-primary" id="addEventBtn">+ New Event</button>
</div>

<div class="card">
  <div class="card-body">
    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Event</th><th>Date</th><th>Time</th><th>Venue</th><th>Created By</th><th style="text-align:right;">Actions</th></tr></thead>
        <tbody>
        <?php if (empty($events)): ?>
          <tr><td colspan="6"><div class="empty-state"><div class="icon">🎉</div>No events scheduled yet.</div></td></tr>
        <?php else: foreach ($events as $e):
            $isPast = strtotime($e['event_date']) < strtotime(date('Y-m-d'));
        ?>
          <tr>
            <td><strong><?= Validator::escape($e['title']) ?></strong> <?= $isPast ? '<span class="badge badge-neutral">Past</span>' : '<span class="badge badge-success">Upcoming</span>' ?></td>
            <td><?= date('d M Y', strtotime($e['event_date'])) ?></td>
            <td><?= $e['start_time'] ? date('h:i A', strtotime($e['start_time'])) . ($e['end_time'] ? ' - ' . date('h:i A', strtotime($e['end_time'])) : '') : '—' ?></td>
            <td><?= Validator::escape($e['venue'] ?? '—') ?></td>
            <td><?= Validator::escape($e['created_by_name'] ?? '—') ?></td>
            <td style="text-align:right;">
              <button class="btn btn-outline btn-icon btn-sm edit-event" data-payload='<?= htmlspecialchars(json_encode($e), ENT_QUOTES, 'UTF-8') ?>' title="Edit">✏️</button>
              <button class="btn btn-outline btn-icon btn-sm delete-event" data-id="<?= (int) $e['id'] ?>" data-title="<?= Validator::escape($e['title']) ?>" title="Delete">🗑️</button>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?= $paginator->render(BASE_URL . '/modules/admin/events.php') ?>
  </div>
</div>

<div class="modal-backdrop-custom" id="eventModal">
  <div class="modal-box">
    <div class="modal-header"><h3 id="eventModalTitle">New Event</h3><button class="modal-close" data-modal-close>&times;</button></div>
    <form id="eventForm">
      <div class="modal-body">
        <?= Csrf::field() ?>
        <input type="hidden" name="event_id" id="ev_id">
        <div class="form-group">
          <label class="form-label">Title <span class="req">*</span></label>
          <input type="text" name="title" id="ev_title" class="form-control" required maxlength="200">
          <div class="form-error"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" id="ev_description" class="form-control" rows="3"></textarea>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Event Date <span class="req">*</span></label>
            <input type="date" name="event_date" id="ev_date" class="form-control" required>
            <div class="form-error"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Venue</label>
            <input type="text" name="venue" id="ev_venue" class="form-control" maxlength="150">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Start Time</label>
            <input type="time" name="start_time" id="ev_start_time" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">End Time</label>
            <input type="time" name="end_time" id="ev_end_time" class="form-control">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Save Event</button>
      </div>
    </form>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
document.getElementById('addEventBtn').addEventListener('click', () => {
  document.getElementById('eventForm').reset();
  document.getElementById('ev_id').value = '';
  document.getElementById('eventModalTitle').textContent = 'New Event';
  Modal.open('eventModal');
});

document.querySelectorAll('.edit-event').forEach(btn => {
  btn.addEventListener('click', () => {
    const e = JSON.parse(btn.getAttribute('data-payload'));
    document.getElementById('eventForm').reset();
    document.getElementById('ev_id').value = e.id;
    document.getElementById('ev_title').value = e.title;
    document.getElementById('ev_description').value = e.description || '';
    document.getElementById('ev_date').value = e.event_date;
    document.getElementById('ev_venue').value = e.venue || '';
    document.getElementById('ev_start_time').value = e.start_time || '';
    document.getElementById('ev_end_time').value = e.end_time || '';
    document.getElementById('eventModalTitle').textContent = 'Edit Event';
    Modal.open('eventModal');
  });
});

document.querySelectorAll('.delete-event').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.getAttribute('data-id');
    const title = btn.getAttribute('data-title');
    if (!confirmAction(`Delete event "${title}"?`)) return;
    const res = await Http.post('events_action.php?action=delete', { id });
    if (res.success) { Toast.success(res.message); setTimeout(() => location.reload(), 700); }
    else Toast.error(res.message);
  });
});

document.getElementById('eventForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  document.querySelectorAll('#eventForm .form-error').forEach(el => el.style.display = 'none');
  document.querySelectorAll('#eventForm .form-control').forEach(el => el.classList.remove('is-invalid'));
  const btn = e.target.querySelector('button[type="submit"]');
  btn.disabled = true;
  const isEdit = !!document.getElementById('ev_id').value;
  const res = await Http.post(`events_action.php?action=${isEdit ? 'update' : 'create'}`, new FormData(e.target), true);
  if (res.success) {
    Toast.success(res.message);
    Modal.close('eventModal');
    setTimeout(() => location.reload(), 700);
  } else {
    Toast.error(res.message);
    if (res.errors) Object.entries(res.errors).forEach(([field, msg]) => {
      const input = document.getElementById('ev_' + field) || document.querySelector(`[name="${field}"]`);
      if (input) { input.classList.add('is-invalid'); const e2 = input.parentElement.querySelector('.form-error'); if (e2) { e2.textContent = msg; e2.style.display = 'block'; } }
    });
  }
  btn.disabled = false;
});
JS;
require __DIR__ . '/../../includes/layout_end.php';
