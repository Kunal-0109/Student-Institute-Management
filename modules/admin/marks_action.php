<?php
/**
 * marks_action.php — Bulk save marks for a given exam+course across students.
 * The `marks` table has a genuine UNIQUE KEY (student_id, exam_id, course_id)
 * with no nullable columns in it, so INSERT ... ON DUPLICATE KEY UPDATE is
 * safe and efficient here (unlike the attendance table).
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

$examId = (int) ($_POST['exam_id'] ?? 0);
$courseId = (int) ($_POST['course_id'] ?? 0);
$recordsJson = $_POST['records'] ?? '[]';

if ($examId <= 0 || $courseId <= 0) {
    Response::error('Invalid exam or course.', 400);
}

$records = json_decode($recordsJson, true);
if (!is_array($records)) {
    Response::error('Invalid marks data.', 400);
}

$recordedBy = null;
if (Auth::hasRole('teacher')) {
    $stmt = $db->prepare('SELECT id FROM teachers WHERE user_id = :uid');
    $stmt->execute([':uid' => Auth::id()]);
    $row = $stmt->fetch();
    $recordedBy = $row['id'] ?? null;

    // SECURITY: a teacher may only record marks for a course they are
    // actually assigned to teach (via class_courses), preventing them
    // from POSTing an arbitrary course_id to tamper with other subjects.
    $teachesCourse = $db->prepare('SELECT 1 FROM class_courses WHERE course_id = :course_id AND teacher_id = :tid LIMIT 1');
    $teachesCourse->execute([':course_id' => $courseId, ':tid' => $recordedBy]);
    if (!$teachesCourse->fetch()) {
        Response::error('You are not assigned to teach this course.', 403);
    }
}

$saved = 0;
$skipped = 0;

try {
    $db->beginTransaction();

    $upsert = $db->prepare(
        'INSERT INTO marks (student_id, exam_id, course_id, marks_obtained, max_marks, grade, recorded_by)
         VALUES (:student_id, :exam_id, :course_id, :marks_obtained, :max_marks, :grade, :recorded_by)
         ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained), max_marks = VALUES(max_marks),
                                  grade = VALUES(grade), recorded_by = VALUES(recorded_by)'
    );

    foreach ($records as $r) {
        $studentId = (int) ($r['student_id'] ?? 0);
        $marksObtained = $r['marks_obtained'] ?? '';
        $maxMarks = $r['max_marks'] ?? '100';
        $grade = Validator::sanitizeString($r['grade'] ?? '');

        if ($studentId <= 0 || $marksObtained === '' || !is_numeric($marksObtained) || !is_numeric($maxMarks)) {
            $skipped++;
            continue;
        }

        $marksObtainedNum = (float) $marksObtained;
        $maxMarksNum = (float) $maxMarks;

        if ($marksObtainedNum < 0 || $maxMarksNum <= 0 || $marksObtainedNum > $maxMarksNum) {
            $skipped++;
            continue; // reject obviously invalid combinations rather than aborting the whole batch
        }

        $upsert->execute([
            ':student_id'     => $studentId,
            ':exam_id'        => $examId,
            ':course_id'      => $courseId,
            ':marks_obtained' => $marksObtainedNum,
            ':max_marks'      => $maxMarksNum,
            ':grade'          => $grade ?: null,
            ':recorded_by'    => $recordedBy,
        ]);
        $saved++;
    }

    $db->commit();
} catch (PDOException $e) {
    $db->rollBack();
    error_log('[marks_action save] ' . $e->getMessage());
    Response::error('Could not save marks. Please try again.', 500);
}

ActivityLog::record(Auth::id(), 'save', 'marks', "Saved marks for exam {$examId}, course {$courseId} ({$saved} records)");

$message = "Marks saved for {$saved} student(s).";
if ($skipped > 0) {
    $message .= " {$skipped} row(s) were skipped due to invalid values.";
}
Response::success($message);
