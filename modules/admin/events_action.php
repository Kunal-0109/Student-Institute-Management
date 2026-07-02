<?php
/**
 * events_action.php — AJAX CRUD endpoint for event management.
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
    case 'update':
        Csrf::verifyRequest();
        handleUpdate($db);
        break;
    case 'delete':
        Csrf::verifyRequest();
        handleDelete($db);
        break;
    default:
        Response::error('Unknown action.', 400);
}

function validateEvent(array $data): Validator
{
    return Validator::make($data)
        ->required('title', 'Title')->max('title', 200, 'Title')
        ->required('event_date', 'Event date')->date('event_date', 'Event date');
}

function handleCreate(PDO $db): void
{
    $data = [
        'title'       => Validator::sanitizeString($_POST['title'] ?? ''),
        'description' => Validator::sanitizeRichText($_POST['description'] ?? ''),
        'event_date'  => Validator::sanitizeString($_POST['event_date'] ?? ''),
        'start_time'  => Validator::sanitizeString($_POST['start_time'] ?? ''),
        'end_time'    => Validator::sanitizeString($_POST['end_time'] ?? ''),
        'venue'       => Validator::sanitizeString($_POST['venue'] ?? ''),
    ];

    $validator = validateEvent($data);
    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    try {
        $db->prepare(
            'INSERT INTO events (title, description, event_date, start_time, end_time, venue, created_by)
             VALUES (:title, :desc, :date, :start, :end, :venue, :creator)'
        )->execute([
            ':title' => $data['title'], ':desc' => $data['description'] ?: null, ':date' => $data['event_date'],
            ':start' => $data['start_time'] ?: null, ':end' => $data['end_time'] ?: null,
            ':venue' => $data['venue'] ?: null, ':creator' => Auth::id(),
        ]);
    } catch (PDOException $e) {
        error_log('[events_action create] ' . $e->getMessage());
        Response::error('Could not create event.', 500);
    }

    ActivityLog::record(Auth::id(), 'create', 'events', "Created event: {$data['title']}");
    Response::success('Event created successfully.');
}

function handleUpdate(PDO $db): void
{
    $id = (int) ($_POST['event_id'] ?? 0);
    if ($id <= 0) {
        Response::error('Invalid event ID.', 400);
    }

    $data = [
        'title'       => Validator::sanitizeString($_POST['title'] ?? ''),
        'description' => Validator::sanitizeRichText($_POST['description'] ?? ''),
        'event_date'  => Validator::sanitizeString($_POST['event_date'] ?? ''),
        'start_time'  => Validator::sanitizeString($_POST['start_time'] ?? ''),
        'end_time'    => Validator::sanitizeString($_POST['end_time'] ?? ''),
        'venue'       => Validator::sanitizeString($_POST['venue'] ?? ''),
    ];

    $validator = validateEvent($data);
    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    try {
        $db->prepare(
            'UPDATE events SET title = :title, description = :desc, event_date = :date, start_time = :start, end_time = :end, venue = :venue WHERE id = :id'
        )->execute([
            ':title' => $data['title'], ':desc' => $data['description'] ?: null, ':date' => $data['event_date'],
            ':start' => $data['start_time'] ?: null, ':end' => $data['end_time'] ?: null,
            ':venue' => $data['venue'] ?: null, ':id' => $id,
        ]);
    } catch (PDOException $e) {
        error_log('[events_action update] ' . $e->getMessage());
        Response::error('Could not update event.', 500);
    }

    ActivityLog::record(Auth::id(), 'update', 'events', "Updated event ID {$id}");
    Response::success('Event updated successfully.');
}

function handleDelete(PDO $db): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $db->prepare('SELECT title FROM events WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $event = $stmt->fetch();
    if (!$event) {
        Response::error('Event not found.', 404);
    }

    $db->prepare('DELETE FROM events WHERE id = :id')->execute([':id' => $id]);
    ActivityLog::record(Auth::id(), 'delete', 'events', "Deleted event: {$event['title']}");
    Response::success('Event deleted successfully.');
}
