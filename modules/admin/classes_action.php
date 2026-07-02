<?php
/**
 * classes_action.php — AJAX CRUD endpoint for class management.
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

function validateClass(array $data): Validator
{
    return Validator::make($data)
        ->required('name', 'Class name')->max('name', 100, 'Class name')
        ->required('academic_year', 'Academic year')->max('academic_year', 20, 'Academic year');
}

function handleCreate(PDO $db): void
{
    $data = [
        'name'             => Validator::sanitizeString($_POST['name'] ?? ''),
        'section'          => Validator::sanitizeString($_POST['section'] ?? ''),
        'academic_year'    => Validator::sanitizeString($_POST['academic_year'] ?? ''),
        'capacity'         => (int) ($_POST['capacity'] ?? 40),
        'class_teacher_id' => (int) ($_POST['class_teacher_id'] ?? 0) ?: null,
    ];

    $validator = validateClass($data);
    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    $check = $db->prepare('SELECT id FROM classes WHERE name = :n AND section = :s AND academic_year = :y');
    $check->execute([':n' => $data['name'], ':s' => $data['section'] ?: null, ':y' => $data['academic_year']]);
    if ($check->fetch()) {
        Response::error('A class with this name, section, and academic year already exists.', 422, ['section' => 'Duplicate class.']);
    }

    try {
        $db->prepare(
            'INSERT INTO classes (name, section, academic_year, capacity, class_teacher_id) VALUES (:name, :section, :year, :cap, :teacher)'
        )->execute([
            ':name' => $data['name'], ':section' => $data['section'] ?: null, ':year' => $data['academic_year'],
            ':cap' => $data['capacity'], ':teacher' => $data['class_teacher_id'],
        ]);
    } catch (PDOException $e) {
        error_log('[classes_action create] ' . $e->getMessage());
        Response::error('Could not create class.', 500);
    }

    ActivityLog::record(Auth::id(), 'create', 'classes', "Created class: {$data['name']}");
    Response::success('Class created successfully.');
}

function handleUpdate(PDO $db): void
{
    $id = (int) ($_POST['class_id'] ?? 0);
    if ($id <= 0) {
        Response::error('Invalid class ID.', 400);
    }

    $data = [
        'name'             => Validator::sanitizeString($_POST['name'] ?? ''),
        'section'          => Validator::sanitizeString($_POST['section'] ?? ''),
        'academic_year'    => Validator::sanitizeString($_POST['academic_year'] ?? ''),
        'capacity'         => (int) ($_POST['capacity'] ?? 40),
        'class_teacher_id' => (int) ($_POST['class_teacher_id'] ?? 0) ?: null,
    ];

    $validator = validateClass($data);
    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    $check = $db->prepare('SELECT id FROM classes WHERE name = :n AND section = :s AND academic_year = :y AND id != :id');
    $check->execute([':n' => $data['name'], ':s' => $data['section'] ?: null, ':y' => $data['academic_year'], ':id' => $id]);
    if ($check->fetch()) {
        Response::error('A class with this name, section, and academic year already exists.', 422, ['section' => 'Duplicate class.']);
    }

    try {
        $stmt = $db->prepare(
            'UPDATE classes SET name = :name, section = :section, academic_year = :year, capacity = :cap, class_teacher_id = :teacher WHERE id = :id'
        );
        $stmt->execute([
            ':name' => $data['name'], ':section' => $data['section'] ?: null, ':year' => $data['academic_year'],
            ':cap' => $data['capacity'], ':teacher' => $data['class_teacher_id'], ':id' => $id,
        ]);
    } catch (PDOException $e) {
        error_log('[classes_action update] ' . $e->getMessage());
        Response::error('Could not update class.', 500);
    }

    ActivityLog::record(Auth::id(), 'update', 'classes', "Updated class ID {$id}");
    Response::success('Class updated successfully.');
}

function handleDelete(PDO $db): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $db->prepare('SELECT name FROM classes WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $class = $stmt->fetch();
    if (!$class) {
        Response::error('Class not found.', 404);
    }

    try {
        // students.class_id is ON DELETE SET NULL, so students become "Unassigned" rather than being deleted.
        $db->prepare('DELETE FROM classes WHERE id = :id')->execute([':id' => $id]);
    } catch (PDOException $e) {
        error_log('[classes_action delete] ' . $e->getMessage());
        Response::error('Could not delete class.', 500);
    }

    ActivityLog::record(Auth::id(), 'delete', 'classes', "Deleted class: {$class['name']}");
    Response::success('Class deleted successfully.');
}
