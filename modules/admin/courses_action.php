<?php
/**
 * courses_action.php — AJAX CRUD endpoint for course management.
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

function validateCourse(array $data): Validator
{
    return Validator::make($data)
        ->required('name', 'Course name')->max('name', 150, 'Course name')
        ->required('code', 'Course code')->max('code', 30, 'Course code')
        ->max('description', 1000, 'Description');
}

function handleCreate(PDO $db): void
{
    $data = [
        'name'          => Validator::sanitizeString($_POST['name'] ?? ''),
        'code'          => Validator::sanitizeString($_POST['code'] ?? ''),
        'department_id' => (int) ($_POST['department_id'] ?? 0) ?: null,
        'credit_hours'  => (int) ($_POST['credit_hours'] ?? 3),
        'description'   => Validator::sanitizeRichText($_POST['description'] ?? ''),
    ];

    $validator = validateCourse($data);
    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    $check = $db->prepare('SELECT id FROM courses WHERE code = :code');
    $check->execute([':code' => $data['code']]);
    if ($check->fetch()) {
        Response::error('A course with this code already exists.', 422, ['code' => 'Already in use.']);
    }

    try {
        $db->prepare(
            'INSERT INTO courses (name, code, department_id, credit_hours, description) VALUES (:name, :code, :dept, :credit, :desc)'
        )->execute([
            ':name' => $data['name'], ':code' => $data['code'], ':dept' => $data['department_id'],
            ':credit' => $data['credit_hours'], ':desc' => $data['description'] ?: null,
        ]);
    } catch (PDOException $e) {
        error_log('[courses_action create] ' . $e->getMessage());
        Response::error('Could not create course.', 500);
    }

    ActivityLog::record(Auth::id(), 'create', 'courses', "Created course: {$data['name']}");
    Response::success('Course created successfully.');
}

function handleUpdate(PDO $db): void
{
    $id = (int) ($_POST['course_id'] ?? 0);
    if ($id <= 0) {
        Response::error('Invalid course ID.', 400);
    }

    $data = [
        'name'          => Validator::sanitizeString($_POST['name'] ?? ''),
        'code'          => Validator::sanitizeString($_POST['code'] ?? ''),
        'department_id' => (int) ($_POST['department_id'] ?? 0) ?: null,
        'credit_hours'  => (int) ($_POST['credit_hours'] ?? 3),
        'description'   => Validator::sanitizeRichText($_POST['description'] ?? ''),
    ];

    $validator = validateCourse($data);
    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    $check = $db->prepare('SELECT id FROM courses WHERE code = :code AND id != :id');
    $check->execute([':code' => $data['code'], ':id' => $id]);
    if ($check->fetch()) {
        Response::error('A course with this code already exists.', 422, ['code' => 'Already in use.']);
    }

    try {
        $stmt = $db->prepare(
            'UPDATE courses SET name = :name, code = :code, department_id = :dept, credit_hours = :credit, description = :desc WHERE id = :id'
        );
        $stmt->execute([
            ':name' => $data['name'], ':code' => $data['code'], ':dept' => $data['department_id'],
            ':credit' => $data['credit_hours'], ':desc' => $data['description'] ?: null, ':id' => $id,
        ]);
        if ($stmt->rowCount() === 0) {
            // Either nothing changed or the course doesn't exist; check existence explicitly.
            $exists = $db->prepare('SELECT id FROM courses WHERE id = :id');
            $exists->execute([':id' => $id]);
            if (!$exists->fetch()) {
                Response::error('Course not found.', 404);
            }
        }
    } catch (PDOException $e) {
        error_log('[courses_action update] ' . $e->getMessage());
        Response::error('Could not update course.', 500);
    }

    ActivityLog::record(Auth::id(), 'update', 'courses', "Updated course ID {$id}");
    Response::success('Course updated successfully.');
}

function handleDelete(PDO $db): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $db->prepare('SELECT name FROM courses WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $course = $stmt->fetch();
    if (!$course) {
        Response::error('Course not found.', 404);
    }

    try {
        // class_courses, marks, timetables reference courses with cascading/restrict rules.
        $db->prepare('DELETE FROM courses WHERE id = :id')->execute([':id' => $id]);
    } catch (PDOException $e) {
        error_log('[courses_action delete] ' . $e->getMessage());
        Response::error('Could not delete course. It may still be referenced by marks, attendance, or timetable records.', 409);
    }

    ActivityLog::record(Auth::id(), 'delete', 'courses', "Deleted course: {$course['name']}");
    Response::success('Course deleted successfully.');
}
