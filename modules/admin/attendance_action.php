<?php
/**
 * attendance_action.php — Bulk save attendance for a class+date.
 * Uses INSERT ... ON DUPLICATE KEY UPDATE against the unique key
 * (student_id, course_id, attendance_date) defined in the schema,
 * so re-saving the same day safely overwrites prior marks.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole(['admin', 'teacher']);

$db = Database::connection();
$action = $_GET['action'] ?? '';

if ($action !== 'save') {
    Response::error('Unknown action.', 400);
}

Csrf::verifyRequest();

$classId = (int) ($_POST['class_id'] ?? 0);
$date = Validator::sanitizeString($_POST['date'] ?? '');
$recordsJson = $_POST['records'] ?? '[]';

if ($classId <= 0) {
    Response::error('Invalid class.', 400);
}
if (!DateTime::createFromFormat('Y-m-d', $date)) {
    Response::error('Invalid date.', 400);
}
if (strtotime($date) > strtotime(date('Y-m-d'))) {
    Response::error('Cannot mark attendance for a future date.', 422);
}

$records = json_decode($recordsJson, true);
if (!is_array($records)) {
    Response::error('Invalid attendance data.', 400);
}

// Determine the marking teacher's teacher.id (NULL for admin-marked records)
$markedBy = null;
if (Auth::hasRole('teacher')) {
    $stmt = $db->prepare('SELECT id FROM teachers WHERE user_id = :uid');
    $stmt->execute([':uid' => Auth::id()]);
    $teacherRow = $stmt->fetch();
    $markedBy = $teacherRow['id'] ?? null;

    // SECURITY: a teacher may only mark attendance for classes they are
    // actually assigned to (as class teacher or as a subject teacher).
    // Without this check, a teacher could POST an arbitrary class_id.
    $ownsClass = $db->prepare(
        'SELECT 1 FROM classes c
         LEFT JOIN class_courses cc ON cc.class_id = c.id
         WHERE c.id = :class_id AND (c.class_teacher_id = :tid1 OR cc.teacher_id = :tid2)
         LIMIT 1'
    );
    $ownsClass->execute([':class_id' => $classId, ':tid1' => $markedBy, ':tid2' => $markedBy]);
    if (!$ownsClass->fetch()) {
        Response::error('You are not assigned to this class.', 403);
    }
}

$validStatuses = ['present', 'absent', 'late', 'excused'];
$saved = 0;

try {
    $db->beginTransaction();

    // NOTE: the `attendance` table's unique key is (student_id, course_id, attendance_date).
    // Since these are class-level (not course-specific) records, course_id is NULL here -
    // and MySQL treats NULLs as distinct values in unique keys, so INSERT ... ON DUPLICATE KEY
    // would NOT reliably catch existing rows. We therefore do an explicit
    // SELECT-then-INSERT/UPDATE per student to guarantee idempotent saves.
    $find = $db->prepare(
        'SELECT id FROM attendance WHERE student_id = :student_id AND class_id = :class_id
         AND attendance_date = :date AND course_id IS NULL LIMIT 1'
    );
    $insert = $db->prepare(
        'INSERT INTO attendance (student_id, class_id, course_id, marked_by, attendance_date, status, remarks)
         VALUES (:student_id, :class_id, NULL, :marked_by, :date, :status, :remarks)'
    );
    $update = $db->prepare(
        'UPDATE attendance SET status = :status, remarks = :remarks, marked_by = :marked_by WHERE id = :id'
    );
    $delete = $db->prepare(
        'DELETE FROM attendance WHERE student_id = :student_id AND class_id = :class_id AND attendance_date = :date AND course_id IS NULL'
    );

    foreach ($records as $r) {
        $studentId = (int) ($r['student_id'] ?? 0);
        $status = $r['status'] ?? '';
        $remarks = Validator::sanitizeString($r['remarks'] ?? '');

        if ($studentId <= 0) {
            continue;
        }

        if ($status === '') {
            // "Unmarked" - remove any existing record for this student/date/class
            $delete->execute([':student_id' => $studentId, ':class_id' => $classId, ':date' => $date]);
            continue;
        }

        if (!in_array($status, $validStatuses, true)) {
            continue; // skip invalid status rather than aborting the whole batch
        }

        $find->execute([':student_id' => $studentId, ':class_id' => $classId, ':date' => $date]);
        $existing = $find->fetch();

        if ($existing) {
            $update->execute([
                ':status' => $status, ':remarks' => $remarks ?: null,
                ':marked_by' => $markedBy, ':id' => $existing['id'],
            ]);
        } else {
            $insert->execute([
                ':student_id' => $studentId, ':class_id' => $classId, ':marked_by' => $markedBy,
                ':date' => $date, ':status' => $status, ':remarks' => $remarks ?: null,
            ]);
        }
        $saved++;
    }

    $db->commit();
} catch (PDOException $e) {
    $db->rollBack();
    error_log('[attendance_action save] ' . $e->getMessage());
    Response::error('Could not save attendance. Please try again.', 500);
}

ActivityLog::record(Auth::id(), 'save', 'attendance', "Saved attendance for class {$classId} on {$date} ({$saved} records)");
Response::success("Attendance saved for {$saved} student(s).");
