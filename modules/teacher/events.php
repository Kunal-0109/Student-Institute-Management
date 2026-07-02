<?php
/**
 * events.php (Teacher) — View upcoming and past school events.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('teacher');

$db = Database::connection();

$countStmt = $db->query("SELECT COUNT(*) FROM events");
$totalItems = (int) $countStmt->fetchColumn();
$paginator = Paginator::fromRequest($totalItems);

$stmt = $db->prepare(
    "SELECT * FROM events ORDER BY event_date DESC, id DESC LIMIT {$paginator->perPage} OFFSET {$paginator->offset}"
);
$stmt->execute();
$events = $stmt->fetchAll();

$pageTitle = 'Events';
$activePage = 'events';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Events</h2><div class="breadcrumb">Teacher / Events</div></div>
</div>

<div class="card">
  <div class="card-body">
    <div class="table-wrapper">
      <table class="data-table">
        <thead><tr><th>Event</th><th>Date</th><th>Time</th><th>Venue</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (empty($events)): ?>
          <tr><td colspan="5"><div class="empty-state"><div class="icon">🎉</div>No events scheduled.</div></td></tr>
        <?php else: foreach ($events as $e):
            $isPast = strtotime($e['event_date']) < strtotime(date('Y-m-d'));
        ?>
          <tr>
            <td><strong><?= Validator::escape($e['title']) ?></strong><div class="text-muted" style="font-size:.75rem;"><?= Validator::escape($e['description'] ?? '') ?></div></td>
            <td><?= date('d M Y', strtotime($e['event_date'])) ?></td>
            <td><?= $e['start_time'] ? date('h:i A', strtotime($e['start_time'])) : '—' ?></td>
            <td><?= Validator::escape($e['venue'] ?? '—') ?></td>
            <td><?= $isPast ? '<span class="badge badge-neutral">Past</span>' : '<span class="badge badge-success">Upcoming</span>' ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?= $paginator->render(BASE_URL . '/modules/teacher/events.php') ?>
  </div>
</div>

<?php require __DIR__ . '/../../includes/layout_end.php'; ?>
