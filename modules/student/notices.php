<?php
/**
 * notices.php (Student) — View notices addressed to students (or everyone).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('student');

$db = Database::connection();

$countStmt = $db->query("SELECT COUNT(*) FROM notices WHERE audience IN ('all','student')");
$totalItems = (int) $countStmt->fetchColumn();
$paginator = Paginator::fromRequest($totalItems);

$stmt = $db->prepare(
    "SELECT n.*, u.full_name AS posted_by_name FROM notices n LEFT JOIN users u ON u.id = n.posted_by
     WHERE n.audience IN ('all','student')
     ORDER BY n.publish_date DESC, n.id DESC
     LIMIT {$paginator->perPage} OFFSET {$paginator->offset}"
);
$stmt->execute();
$notices = $stmt->fetchAll();

$pageTitle = 'Notices';
$activePage = 'notices';
require __DIR__ . '/../../includes/layout_start.php';
?>

<div class="page-header">
  <div><h2>Notices</h2><div class="breadcrumb">Student / Notices</div></div>
</div>

<div class="card">
  <div class="card-body">
    <?php if (empty($notices)): ?>
      <div class="empty-state"><div class="icon">📢</div>No notices to show.</div>
    <?php else: foreach ($notices as $n):
        $prBadge = ['urgent' => 'danger', 'high' => 'warning', 'normal' => 'info', 'low' => 'neutral'][$n['priority']] ?? 'neutral';
    ?>
      <div style="padding:1rem 0;border-bottom:1px solid var(--border-color);">
        <div class="d-flex justify-between align-center">
          <h3 style="margin:0;font-size:.95rem;"><?= Validator::escape($n['title']) ?></h3>
          <span class="badge badge-<?= $prBadge ?>"><?= Validator::escape($n['priority']) ?></span>
        </div>
        <p style="font-size:.85rem;color:var(--text-secondary);margin:.5rem 0;white-space:pre-wrap;"><?= Validator::escape($n['content']) ?></p>
        <div class="text-muted" style="font-size:.75rem;">Posted by <?= Validator::escape($n['posted_by_name'] ?? 'Admin') ?> on <?= date('d M Y', strtotime($n['publish_date'])) ?></div>
      </div>
    <?php endforeach; endif; ?>
    <?= $paginator->render(BASE_URL . '/modules/student/notices.php') ?>
  </div>
</div>

<?php require __DIR__ . '/../../includes/layout_end.php'; ?>
