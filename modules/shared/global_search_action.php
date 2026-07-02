<?php
/**
 * global_search_action.php (Shared)
 * ------------------------------------------------------------
 * Powers the topbar "Quick search" box. Returns a small set of
 * matching results across the entities relevant to the logged-in
 * user's role, each tagged with a type, label, and a URL to jump to.
 *
 * SECURITY: results are scoped by role so a student can't search up
 * other students' records, a teacher only sees their own classes'
 * students, etc. This mirrors the same ownership rules enforced
 * elsewhere (attendance_action.php, marks_action.php).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireLogin();

$query = trim((string) ($_GET['q'] ?? ''));

if (mb_strlen($query) < 2) {
    Response::success('', ['results' => []]);
}

$db = Database::connection();
$like = '%' . $query . '%';
$results = [];
$role = Auth::role();

// ------------------------------------------------------------------
// Admin: can search students, teachers, courses, classes, notices
// ------------------------------------------------------------------
if ($role === 'admin') {
    $stmt = $db->prepare(
        "SELECT s.id, u.full_name, s.admission_no FROM students s
         JOIN users u ON u.id = s.user_id
         WHERE u.full_name LIKE :q1 OR s.admission_no LIKE :q2 LIMIT 5"
    );
    $stmt->execute([':q1' => $like, ':q2' => $like]);
    foreach ($stmt->fetchAll() as $row) {
        $results[] = [
            'type' => 'Student', 'icon' => '🎓',
            'label' => $row['full_name'], 'sub' => $row['admission_no'],
            'url' => BASE_URL . '/modules/admin/students.php?search=' . urlencode($row['full_name']),
        ];
    }

    $stmt = $db->prepare(
        "SELECT t.id, u.full_name, t.employee_code FROM teachers t
         JOIN users u ON u.id = t.user_id
         WHERE u.full_name LIKE :q1 OR t.employee_code LIKE :q2 LIMIT 5"
    );
    $stmt->execute([':q1' => $like, ':q2' => $like]);
    foreach ($stmt->fetchAll() as $row) {
        $results[] = [
            'type' => 'Teacher', 'icon' => '👨‍🏫',
            'label' => $row['full_name'], 'sub' => $row['employee_code'],
            'url' => BASE_URL . '/modules/admin/teachers.php?search=' . urlencode($row['full_name']),
        ];
    }

    $stmt = $db->prepare("SELECT id, name, code FROM courses WHERE name LIKE :q1 OR code LIKE :q2 LIMIT 5");
    $stmt->execute([':q1' => $like, ':q2' => $like]);
    foreach ($stmt->fetchAll() as $row) {
        $results[] = [
            'type' => 'Course', 'icon' => '📘',
            'label' => $row['name'], 'sub' => $row['code'],
            'url' => BASE_URL . '/modules/admin/courses.php?search=' . urlencode($row['name']),
        ];
    }

    $stmt = $db->prepare("SELECT id, title FROM notices WHERE title LIKE :q LIMIT 5");
    $stmt->execute([':q' => $like]);
    foreach ($stmt->fetchAll() as $row) {
        $results[] = [
            'type' => 'Notice', 'icon' => '📢',
            'label' => $row['title'], 'sub' => '',
            'url' => BASE_URL . '/modules/admin/notices.php',
        ];
    }
}

// ------------------------------------------------------------------
// Teacher: can search only within their own classes' students + their courses
// ------------------------------------------------------------------
if ($role === 'teacher') {
    $stmt = $db->prepare('SELECT id FROM teachers WHERE user_id = :uid');
    $stmt->execute([':uid' => Auth::id()]);
    $teacherId = $stmt->fetchColumn() ?: 0;

    $stmt = $db->prepare(
        "SELECT DISTINCT s.id, u.full_name, s.admission_no
         FROM students s
         JOIN users u ON u.id = s.user_id
         JOIN classes c ON c.id = s.class_id
         LEFT JOIN class_courses cc ON cc.class_id = c.id
         WHERE (c.class_teacher_id = :tid1 OR cc.teacher_id = :tid2)
           AND (u.full_name LIKE :q1 OR s.admission_no LIKE :q2)
         LIMIT 8"
    );
    $stmt->execute([':tid1' => $teacherId, ':tid2' => $teacherId, ':q1' => $like, ':q2' => $like]);
    foreach ($stmt->fetchAll() as $row) {
        $results[] = [
            'type' => 'Student', 'icon' => '🎓',
            'label' => $row['full_name'], 'sub' => $row['admission_no'],
            'url' => BASE_URL . '/modules/teacher/classes.php',
        ];
    }

    $stmt = $db->prepare(
        "SELECT DISTINCT co.id, co.name, co.code FROM courses co
         JOIN class_courses cc ON cc.course_id = co.id
         WHERE cc.teacher_id = :tid AND (co.name LIKE :q1 OR co.code LIKE :q2) LIMIT 5"
    );
    $stmt->execute([':tid' => $teacherId, ':q1' => $like, ':q2' => $like]);
    foreach ($stmt->fetchAll() as $row) {
        $results[] = [
            'type' => 'Course', 'icon' => '📘',
            'label' => $row['name'], 'sub' => $row['code'],
            'url' => BASE_URL . '/modules/teacher/marks.php',
        ];
    }
}

// ------------------------------------------------------------------
// Student: can search only their own notices/events (no other students' data)
// ------------------------------------------------------------------
if ($role === 'student') {
    $stmt = $db->prepare("SELECT id, title FROM notices WHERE audience IN ('all','student') AND title LIKE :q LIMIT 5");
    $stmt->execute([':q' => $like]);
    foreach ($stmt->fetchAll() as $row) {
        $results[] = [
            'type' => 'Notice', 'icon' => '📢',
            'label' => $row['title'], 'sub' => '',
            'url' => BASE_URL . '/modules/student/notices.php',
        ];
    }

    $stmt = $db->prepare("SELECT id, title FROM events WHERE title LIKE :q LIMIT 5");
    $stmt->execute([':q' => $like]);
    foreach ($stmt->fetchAll() as $row) {
        $results[] = [
            'type' => 'Event', 'icon' => '🎉',
            'label' => $row['title'], 'sub' => '',
            'url' => BASE_URL . '/modules/student/events.php',
        ];
    }
}

Response::success('', ['results' => $results]);
