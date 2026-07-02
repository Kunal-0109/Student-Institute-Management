<?php
/**
 * timetable_action.php — AJAX endpoint for managing timetable slots.
 * Includes overlap detection so a class can't be double-booked at the
 * same day/time, and so a teacher can't be scheduled in two places at once.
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
        'class_id'    => (int) ($_POST['class_id'] ?? 0),
        'course_id'   => (int) ($_POST['course_id'] ?? 0),
        'teacher_id'  => (int) ($_POST['teacher_id'] ?? 0) ?: null,
        'day_of_week' => Validator::sanitizeString($_POST['day_of_week'] ?? ''),
        'start_time'  => Validator::sanitizeString($_POST['start_time'] ?? ''),
        'end_time'    => Validator::sanitizeString($_POST['end_time'] ?? ''),
        'room_no'     => Validator::sanitizeString($_POST['room_no'] ?? ''),
    ];

    $validDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $validator = Validator::make($data)
        ->required('class_id', 'Class')
        ->required('course_id', 'Course')
        ->required('day_of_week', 'Day of week')->in('day_of_week', $validDays, 'Day of week')
        ->required('start_time', 'Start time')
        ->required('end_time', 'End time');

    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    if ($data['start_time'] >= $data['end_time']) {
        Response::error('End time must be after start time.', 422, ['end_time' => 'Must be after start time.']);
    }

    // ---- Overlap check: same class, same day, overlapping time range -----
    $classOverlap = $db->prepare(
        'SELECT id FROM timetables
         WHERE class_id = :class_id AND day_of_week = :day
         AND start_time < :end_time AND end_time > :start_time'
    );
    $classOverlap->execute([
        ':class_id' => $data['class_id'], ':day' => $data['day_of_week'],
        ':start_time' => $data['start_time'], ':end_time' => $data['end_time'],
    ]);
    if ($classOverlap->fetch()) {
        Response::error('This class already has a session scheduled at this time.', 422, ['start_time' => 'Time slot conflicts with an existing entry.']);
    }

    // ---- Overlap check: same teacher, same day, overlapping time range (if a teacher is assigned) ----
    if ($data['teacher_id']) {
        $teacherOverlap = $db->prepare(
            'SELECT id FROM timetables
             WHERE teacher_id = :teacher_id AND day_of_week = :day
             AND start_time < :end_time AND end_time > :start_time'
        );
        $teacherOverlap->execute([
            ':teacher_id' => $data['teacher_id'], ':day' => $data['day_of_week'],
            ':start_time' => $data['start_time'], ':end_time' => $data['end_time'],
        ]);
        if ($teacherOverlap->fetch()) {
            Response::error('This teacher is already scheduled for another class at this time.', 422, ['teacher_id' => 'Teacher has a conflicting slot.']);
        }
    }

    try {
        $db->prepare(
            'INSERT INTO timetables (class_id, course_id, teacher_id, day_of_week, start_time, end_time, room_no)
             VALUES (:class_id, :course_id, :teacher_id, :day, :start, :end, :room)'
        )->execute([
            ':class_id' => $data['class_id'], ':course_id' => $data['course_id'], ':teacher_id' => $data['teacher_id'],
            ':day' => $data['day_of_week'], ':start' => $data['start_time'], ':end' => $data['end_time'],
            ':room' => $data['room_no'] ?: null,
        ]);
    } catch (PDOException $e) {
        error_log('[timetable_action create] ' . $e->getMessage());
        Response::error('Could not add timetable slot.', 500);
    }

    ActivityLog::record(Auth::id(), 'create', 'timetable', "Added timetable slot for class {$data['class_id']}");
    Response::success('Timetable slot added successfully.');
}

function handleDelete(PDO $db): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $db->prepare('SELECT id FROM timetables WHERE id = :id');
    $stmt->execute([':id' => $id]);
    if (!$stmt->fetch()) {
        Response::error('Timetable slot not found.', 404);
    }

    $db->prepare('DELETE FROM timetables WHERE id = :id')->execute([':id' => $id]);
    ActivityLog::record(Auth::id(), 'delete', 'timetable', "Deleted timetable slot ID {$id}");
    Response::success('Timetable slot removed successfully.');
}
