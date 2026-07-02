<?php
/**
 * notices_action.php — AJAX endpoint for creating/deleting notices.
 * Shared by the admin notices page and the dashboard "quick notice" modal.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        Csrf::verifyRequest();
        handleCreate($db);
        break;
    case 'delete':
        Csrf::verifyRequest();
        handleDelete($db);
        break;
    default:
        Response::error('Unknown action.', 400);
}

function handleCreate(PDO $db): void
{
    $data = [
        'title'        => Validator::sanitizeString($_POST['title'] ?? ''),
        'content'      => Validator::sanitizeRichText($_POST['content'] ?? ''),
        'audience'     => Validator::sanitizeString($_POST['audience'] ?? 'all'),
        'priority'     => Validator::sanitizeString($_POST['priority'] ?? 'normal'),
        'publish_date' => Validator::sanitizeString($_POST['publish_date'] ?? date('Y-m-d')),
        'expiry_date'  => Validator::sanitizeString($_POST['expiry_date'] ?? ''),
    ];

    $validator = Validator::make($data)
        ->required('title', 'Title')->max('title', 200, 'Title')
        ->required('content', 'Content')
        ->in('audience', ['all', 'admin', 'teacher', 'student'], 'Audience')
        ->in('priority', ['low', 'normal', 'high', 'urgent'], 'Priority');

    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    try {
        $db->prepare(
            'INSERT INTO notices (title, content, audience, priority, posted_by, publish_date, expiry_date)
             VALUES (:title, :content, :audience, :priority, :posted_by, :publish, :expiry)'
        )->execute([
            ':title' => $data['title'], ':content' => $data['content'], ':audience' => $data['audience'],
            ':priority' => $data['priority'], ':posted_by' => Auth::id(),
            ':publish' => $data['publish_date'] ?: date('Y-m-d'), ':expiry' => $data['expiry_date'] ?: null,
        ]);
    } catch (PDOException $e) {
        error_log('[notices_action create] ' . $e->getMessage());
        Response::error('Could not create notice.', 500);
    }

    ActivityLog::record(Auth::id(), 'create', 'notices', "Posted notice: {$data['title']}");
    Response::success('Notice posted successfully.');
}

function handleDelete(PDO $db): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $db->prepare('SELECT title FROM notices WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $notice = $stmt->fetch();
    if (!$notice) {
        Response::error('Notice not found.', 404);
    }

    $db->prepare('DELETE FROM notices WHERE id = :id')->execute([':id' => $id]);
    ActivityLog::record(Auth::id(), 'delete', 'notices', "Deleted notice: {$notice['title']}");
    Response::success('Notice deleted successfully.');
}
