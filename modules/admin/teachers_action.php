<?php
/**
 * teachers_action.php — AJAX CRUD endpoint for teacher management.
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
    $stmt = $db->prepare('SELECT t.*, u.full_name, u.email, u.phone, u.status FROM teachers t JOIN users u ON u.id = t.user_id WHERE t.id = :id');
    $stmt->execute([':id' => $id]);
    $teacher = $stmt->fetch();
    if (!$teacher) {
        Response::error('Teacher not found.', 404);
    }
    Response::success('', $teacher);
}

function validateTeacher(array $data, bool $isCreate): Validator
{
    $v = Validator::make($data)
        ->required('full_name', 'Full name')->max('full_name', 100, 'Full name')
        ->required('email', 'Email')->email('email')
        ->required('employee_code', 'Employee code')->max('employee_code', 30, 'Employee code');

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
        'full_name'      => Validator::sanitizeString($_POST['full_name'] ?? ''),
        'email'          => Validator::sanitizeString($_POST['email'] ?? ''),
        'phone'          => Validator::sanitizeString($_POST['phone'] ?? ''),
        'employee_code'  => Validator::sanitizeString($_POST['employee_code'] ?? ''),
        'department_id'  => (int) ($_POST['department_id'] ?? 0) ?: null,
        'designation'    => Validator::sanitizeString($_POST['designation'] ?? ''),
        'qualification'  => Validator::sanitizeString($_POST['qualification'] ?? ''),
        'joining_date'   => Validator::sanitizeString($_POST['joining_date'] ?? ''),
        'salary'         => $_POST['salary'] ?? null,
        'password'       => (string) ($_POST['password'] ?? ''),
    ];

    $validator = validateTeacher($data, true);
    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    $emailCheck = $db->prepare('SELECT id FROM users WHERE email = :e');
    $emailCheck->execute([':e' => $data['email']]);
    if ($emailCheck->fetch()) {
        Response::error('A user with this email already exists.', 422, ['email' => 'Email already in use.']);
    }
    $codeCheck = $db->prepare('SELECT id FROM teachers WHERE employee_code = :c');
    $codeCheck->execute([':c' => $data['employee_code']]);
    if ($codeCheck->fetch()) {
        Response::error('This employee code is already in use.', 422, ['employee_code' => 'Already in use.']);
    }

    try {
        $db->beginTransaction();
        $teacherRoleId = 2; // 'teacher'

        $stmt = $db->prepare(
            'INSERT INTO users (uuid, role_id, full_name, email, phone, password_hash, status)
             VALUES (UUID(), :role_id, :full_name, :email, :phone, :password_hash, "active")'
        );
        $stmt->execute([
            ':role_id'       => $teacherRoleId,
            ':full_name'     => $data['full_name'],
            ':email'         => $data['email'],
            ':phone'         => $data['phone'] ?: null,
            ':password_hash' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
        ]);
        $userId = (int) $db->lastInsertId();

        $stmt = $db->prepare(
            'INSERT INTO teachers (user_id, employee_code, department_id, designation, qualification, joining_date, salary)
             VALUES (:user_id, :code, :dept, :designation, :qualification, :joining, :salary)'
        );
        $stmt->execute([
            ':user_id'      => $userId,
            ':code'         => $data['employee_code'],
            ':dept'         => $data['department_id'],
            ':designation'  => $data['designation'] ?: null,
            ':qualification'=> $data['qualification'] ?: null,
            ':joining'      => $data['joining_date'] ?: null,
            ':salary'       => $data['salary'] !== '' ? $data['salary'] : null,
        ]);

        $db->commit();
    } catch (PDOException $e) {
        $db->rollBack();
        error_log('[teachers_action create] ' . $e->getMessage());
        Response::error('Could not create teacher. Please try again.', 500);
    }

    ActivityLog::record(Auth::id(), 'create', 'teachers', "Created teacher: {$data['full_name']}");
    Response::success('Teacher created successfully.');
}

function handleUpdate(PDO $db): void
{
    $teacherId = (int) ($_POST['teacher_id'] ?? 0);
    if ($teacherId <= 0) {
        Response::error('Invalid teacher ID.', 400);
    }

    $existing = $db->prepare('SELECT t.*, u.id AS user_id FROM teachers t JOIN users u ON u.id = t.user_id WHERE t.id = :id');
    $existing->execute([':id' => $teacherId]);
    $current = $existing->fetch();
    if (!$current) {
        Response::error('Teacher not found.', 404);
    }

    $data = [
        'full_name'      => Validator::sanitizeString($_POST['full_name'] ?? ''),
        'email'          => Validator::sanitizeString($_POST['email'] ?? ''),
        'phone'          => Validator::sanitizeString($_POST['phone'] ?? ''),
        'employee_code'  => Validator::sanitizeString($_POST['employee_code'] ?? ''),
        'department_id'  => (int) ($_POST['department_id'] ?? 0) ?: null,
        'designation'    => Validator::sanitizeString($_POST['designation'] ?? ''),
        'qualification'  => Validator::sanitizeString($_POST['qualification'] ?? ''),
        'joining_date'   => Validator::sanitizeString($_POST['joining_date'] ?? ''),
        'salary'         => $_POST['salary'] ?? null,
        'password'       => (string) ($_POST['password'] ?? ''),
    ];

    $validator = validateTeacher($data, false);
    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    $emailCheck = $db->prepare('SELECT id FROM users WHERE email = :e AND id != :uid');
    $emailCheck->execute([':e' => $data['email'], ':uid' => $current['user_id']]);
    if ($emailCheck->fetch()) {
        Response::error('A user with this email already exists.', 422, ['email' => 'Email already in use.']);
    }
    $codeCheck = $db->prepare('SELECT id FROM teachers WHERE employee_code = :c AND id != :tid');
    $codeCheck->execute([':c' => $data['employee_code'], ':tid' => $teacherId]);
    if ($codeCheck->fetch()) {
        Response::error('This employee code is already in use.', 422, ['employee_code' => 'Already in use.']);
    }

    try {
        $db->beginTransaction();

        $userSql = 'UPDATE users SET full_name = :full_name, email = :email, phone = :phone' .
                   (!empty($data['password']) ? ', password_hash = :password_hash' : '') . ' WHERE id = :user_id';
        $userParams = [
            ':full_name' => $data['full_name'],
            ':email'     => $data['email'],
            ':phone'     => $data['phone'] ?: null,
            ':user_id'   => $current['user_id'],
        ];
        if (!empty($data['password'])) {
            $userParams[':password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }
        $db->prepare($userSql)->execute($userParams);

        $db->prepare(
            'UPDATE teachers SET employee_code = :code, department_id = :dept, designation = :designation,
             qualification = :qualification, joining_date = :joining, salary = :salary WHERE id = :id'
        )->execute([
            ':code'          => $data['employee_code'],
            ':dept'          => $data['department_id'],
            ':designation'   => $data['designation'] ?: null,
            ':qualification' => $data['qualification'] ?: null,
            ':joining'       => $data['joining_date'] ?: null,
            ':salary'        => $data['salary'] !== '' ? $data['salary'] : null,
            ':id'            => $teacherId,
        ]);

        $db->commit();
    } catch (PDOException $e) {
        $db->rollBack();
        error_log('[teachers_action update] ' . $e->getMessage());
        Response::error('Could not update teacher. Please try again.', 500);
    }

    ActivityLog::record(Auth::id(), 'update', 'teachers', "Updated teacher ID {$teacherId}");
    Response::success('Teacher updated successfully.');
}

function handleDelete(PDO $db): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $db->prepare('SELECT t.*, u.id AS user_id, u.full_name FROM teachers t JOIN users u ON u.id = t.user_id WHERE t.id = :id');
    $stmt->execute([':id' => $id]);
    $teacher = $stmt->fetch();
    if (!$teacher) {
        Response::error('Teacher not found.', 404);
    }

    try {
        $db->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $teacher['user_id']]);
    } catch (PDOException $e) {
        error_log('[teachers_action delete] ' . $e->getMessage());
        Response::error('Could not delete teacher. Please try again.', 500);
    }

    ActivityLog::record(Auth::id(), 'delete', 'teachers', "Deleted teacher: {$teacher['full_name']}");
    Response::success('Teacher deleted successfully.');
}
