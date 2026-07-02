<?php
/**
 * students_action.php — AJAX CRUD endpoint for student management.
 * Actions: get, create, update, delete (via ?action=...)
 *
 * All writes use PDO transactions because a "student" spans two tables
 * (users + students) that must stay in sync.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get':
        handleGet($db);
        break;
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

function handleGet(PDO $db): void
{
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        Response::error('Invalid student ID.', 400);
    }

    $stmt = $db->prepare(
        "SELECT s.*, u.full_name, u.email, u.phone, u.gender, u.dob, u.status, u.profile_photo,
                c.name AS class_name, c.section
         FROM students s
         JOIN users u ON u.id = s.user_id
         LEFT JOIN classes c ON c.id = s.class_id
         WHERE s.id = :id LIMIT 1"
    );
    $stmt->execute([':id' => $id]);
    $student = $stmt->fetch();

    if (!$student) {
        Response::error('Student not found.', 404);
    }
    if ($student['class_name']) {
        $student['class_name'] = $student['class_name'] . ($student['section'] ? ' - ' . $student['section'] : '');
    }

    Response::success('', $student);
}

function validateCommon(array $data, bool $isCreate): Validator
{
    $v = Validator::make($data)
        ->required('full_name', 'Full name')
        ->max('full_name', 100, 'Full name')
        ->required('email', 'Email')
        ->email('email')
        ->required('admission_no', 'Admission number')
        ->max('admission_no', 30, 'Admission number');

    if ($isCreate) {
        $v->required('password', 'Password')->strongPassword('password');
    } elseif (!empty($data['password'])) {
        $v->strongPassword('password');
    }

    return $v;
}

function handleCreate(PDO $db): void
{
    $data = [
        'full_name'         => Validator::sanitizeString($_POST['full_name'] ?? ''),
        'email'             => Validator::sanitizeString($_POST['email'] ?? ''),
        'phone'             => Validator::sanitizeString($_POST['phone'] ?? ''),
        'gender'            => Validator::sanitizeString($_POST['gender'] ?? ''),
        'dob'               => Validator::sanitizeString($_POST['dob'] ?? ''),
        'admission_no'      => Validator::sanitizeString($_POST['admission_no'] ?? ''),
        'roll_no'           => Validator::sanitizeString($_POST['roll_no'] ?? ''),
        'class_id'          => (int) ($_POST['class_id'] ?? 0) ?: null,
        'guardian_name'     => Validator::sanitizeString($_POST['guardian_name'] ?? ''),
        'guardian_phone'    => Validator::sanitizeString($_POST['guardian_phone'] ?? ''),
        'guardian_relation' => Validator::sanitizeString($_POST['guardian_relation'] ?? ''),
        'blood_group'       => Validator::sanitizeString($_POST['blood_group'] ?? ''),
        'password'          => (string) ($_POST['password'] ?? ''),
    ];

    $validator = validateCommon($data, true);
    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    // Uniqueness checks
    $emailCheck = $db->prepare('SELECT id FROM users WHERE email = :e LIMIT 1');
    $emailCheck->execute([':e' => $data['email']]);
    if ($emailCheck->fetch()) {
        Response::error('A user with this email already exists.', 422, ['email' => 'Email already in use.']);
    }
    $admCheck = $db->prepare('SELECT id FROM students WHERE admission_no = :a LIMIT 1');
    $admCheck->execute([':a' => $data['admission_no']]);
    if ($admCheck->fetch()) {
        Response::error('This admission number is already in use.', 422, ['admission_no' => 'Already in use.']);
    }

    // Handle optional profile photo upload BEFORE the transaction so a failed
    // upload doesn't leave a half-created DB record.
    $photoFilename = null;
    if (!empty($_FILES['profile_photo']['name'])) {
        $upload = FileUploader::upload($_FILES['profile_photo'], UPLOAD_PROFILE_PATH, ALLOWED_IMAGE_TYPES);
        if (!$upload['success']) {
            Response::error($upload['message'], 422);
        }
        $photoFilename = $upload['filename'];
    }

    try {
        $db->beginTransaction();

        $studentRoleId = 3; // 'student' role - seeded as fixed id in schema

        $stmt = $db->prepare(
            'INSERT INTO users (uuid, role_id, full_name, email, phone, password_hash, gender, dob, profile_photo, status)
             VALUES (UUID(), :role_id, :full_name, :email, :phone, :password_hash, :gender, :dob, :photo, "active")'
        );
        $stmt->execute([
            ':role_id'       => $studentRoleId,
            ':full_name'     => $data['full_name'],
            ':email'         => $data['email'],
            ':phone'         => $data['phone'] ?: null,
            ':password_hash' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            ':gender'        => $data['gender'] ?: null,
            ':dob'           => $data['dob'] ?: null,
            ':photo'         => $photoFilename,
        ]);
        $userId = (int) $db->lastInsertId();

        $stmt = $db->prepare(
            'INSERT INTO students (user_id, admission_no, roll_no, class_id, guardian_name, guardian_phone, guardian_relation, admission_date, blood_group)
             VALUES (:user_id, :adm, :roll, :class_id, :gname, :gphone, :grelation, CURDATE(), :blood)'
        );
        $stmt->execute([
            ':user_id'   => $userId,
            ':adm'       => $data['admission_no'],
            ':roll'      => $data['roll_no'] ?: null,
            ':class_id'  => $data['class_id'],
            ':gname'     => $data['guardian_name'] ?: null,
            ':gphone'    => $data['guardian_phone'] ?: null,
            ':grelation' => $data['guardian_relation'] ?: null,
            ':blood'     => $data['blood_group'] ?: null,
        ]);

        $db->commit();
    } catch (PDOException $e) {
        $db->rollBack();
        if ($photoFilename) {
            FileUploader::delete(UPLOAD_PROFILE_PATH . '/' . $photoFilename);
        }
        error_log('[students_action create] ' . $e->getMessage());
        Response::error('Could not create student. Please try again.', 500);
    }

    ActivityLog::record(Auth::id(), 'create', 'students', "Created student: {$data['full_name']} ({$data['admission_no']})");
    Response::success('Student created successfully.');
}

function handleUpdate(PDO $db): void
{
    $studentId = (int) ($_POST['student_id'] ?? 0);
    if ($studentId <= 0) {
        Response::error('Invalid student ID.', 400);
    }

    $existing = $db->prepare('SELECT s.*, u.id AS user_id FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = :id');
    $existing->execute([':id' => $studentId]);
    $current = $existing->fetch();
    if (!$current) {
        Response::error('Student not found.', 404);
    }

    $data = [
        'full_name'         => Validator::sanitizeString($_POST['full_name'] ?? ''),
        'email'             => Validator::sanitizeString($_POST['email'] ?? ''),
        'phone'             => Validator::sanitizeString($_POST['phone'] ?? ''),
        'gender'            => Validator::sanitizeString($_POST['gender'] ?? ''),
        'dob'               => Validator::sanitizeString($_POST['dob'] ?? ''),
        'admission_no'      => Validator::sanitizeString($_POST['admission_no'] ?? ''),
        'roll_no'           => Validator::sanitizeString($_POST['roll_no'] ?? ''),
        'class_id'          => (int) ($_POST['class_id'] ?? 0) ?: null,
        'guardian_name'     => Validator::sanitizeString($_POST['guardian_name'] ?? ''),
        'guardian_phone'    => Validator::sanitizeString($_POST['guardian_phone'] ?? ''),
        'guardian_relation' => Validator::sanitizeString($_POST['guardian_relation'] ?? ''),
        'blood_group'       => Validator::sanitizeString($_POST['blood_group'] ?? ''),
        'password'          => (string) ($_POST['password'] ?? ''),
    ];

    $validator = validateCommon($data, false);
    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    // Uniqueness checks excluding self
    $emailCheck = $db->prepare('SELECT id FROM users WHERE email = :e AND id != :uid LIMIT 1');
    $emailCheck->execute([':e' => $data['email'], ':uid' => $current['user_id']]);
    if ($emailCheck->fetch()) {
        Response::error('A user with this email already exists.', 422, ['email' => 'Email already in use.']);
    }
    $admCheck = $db->prepare('SELECT id FROM students WHERE admission_no = :a AND id != :sid LIMIT 1');
    $admCheck->execute([':a' => $data['admission_no'], ':sid' => $studentId]);
    if ($admCheck->fetch()) {
        Response::error('This admission number is already in use.', 422, ['admission_no' => 'Already in use.']);
    }

    $photoFilename = null;
    if (!empty($_FILES['profile_photo']['name'])) {
        $upload = FileUploader::upload($_FILES['profile_photo'], UPLOAD_PROFILE_PATH, ALLOWED_IMAGE_TYPES);
        if (!$upload['success']) {
            Response::error($upload['message'], 422);
        }
        $photoFilename = $upload['filename'];
    }

    try {
        $db->beginTransaction();

        $userSql = 'UPDATE users SET full_name = :full_name, email = :email, phone = :phone,
                     gender = :gender, dob = :dob' . ($photoFilename ? ', profile_photo = :photo' : '') .
                     (!empty($data['password']) ? ', password_hash = :password_hash' : '') .
                     ' WHERE id = :user_id';
        $userParams = [
            ':full_name' => $data['full_name'],
            ':email'     => $data['email'],
            ':phone'     => $data['phone'] ?: null,
            ':gender'    => $data['gender'] ?: null,
            ':dob'       => $data['dob'] ?: null,
            ':user_id'   => $current['user_id'],
        ];
        if ($photoFilename) {
            $userParams[':photo'] = $photoFilename;
        }
        if (!empty($data['password'])) {
            $userParams[':password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }
        $db->prepare($userSql)->execute($userParams);

        $db->prepare(
            'UPDATE students SET admission_no = :adm, roll_no = :roll, class_id = :class_id,
             guardian_name = :gname, guardian_phone = :gphone, guardian_relation = :grelation, blood_group = :blood
             WHERE id = :id'
        )->execute([
            ':adm'       => $data['admission_no'],
            ':roll'      => $data['roll_no'] ?: null,
            ':class_id'  => $data['class_id'],
            ':gname'     => $data['guardian_name'] ?: null,
            ':gphone'    => $data['guardian_phone'] ?: null,
            ':grelation' => $data['guardian_relation'] ?: null,
            ':blood'     => $data['blood_group'] ?: null,
            ':id'        => $studentId,
        ]);

        $db->commit();

        // Delete old photo only after successful commit, to avoid orphaning files on failure
        if ($photoFilename && $current['profile_photo']) {
            FileUploader::delete(UPLOAD_PROFILE_PATH . '/' . $current['profile_photo']);
        }
    } catch (PDOException $e) {
        $db->rollBack();
        if ($photoFilename) {
            FileUploader::delete(UPLOAD_PROFILE_PATH . '/' . $photoFilename);
        }
        error_log('[students_action update] ' . $e->getMessage());
        Response::error('Could not update student. Please try again.', 500);
    }

    ActivityLog::record(Auth::id(), 'update', 'students', "Updated student ID {$studentId}");
    Response::success('Student updated successfully.');
}

function handleDelete(PDO $db): void
{
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        Response::error('Invalid student ID.', 400);
    }

    $stmt = $db->prepare('SELECT s.*, u.id AS user_id, u.full_name FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = :id');
    $stmt->execute([':id' => $id]);
    $student = $stmt->fetch();
    if (!$student) {
        Response::error('Student not found.', 404);
    }

    try {
        // Deleting the parent `users` row cascades to `students` and all
        // dependent rows (attendance, marks, fee_payments) via ON DELETE CASCADE.
        $db->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $student['user_id']]);
    } catch (PDOException $e) {
        error_log('[students_action delete] ' . $e->getMessage());
        Response::error('Could not delete student. Please try again.', 500);
    }

    if ($student['profile_photo']) {
        FileUploader::delete(UPLOAD_PROFILE_PATH . '/' . $student['profile_photo']);
    }

    ActivityLog::record(Auth::id(), 'delete', 'students', "Deleted student: {$student['full_name']}");
    Response::success('Student deleted successfully.');
}
