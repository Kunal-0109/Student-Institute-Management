<?php
/**
 * profile_action.php (Shared) — Update own profile info or photo.
 * SECURITY: always operates on Auth::id() - the logged-in user can only
 * ever modify their own row, never an id passed from the client.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireLogin();

$db = Database::connection();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'update':
        Csrf::verifyRequest();
        handleUpdate($db);
        break;
    case 'photo':
        Csrf::verifyRequest();
        handlePhoto($db);
        break;
    default:
        Response::error('Unknown action.', 400);
}

function handleUpdate(PDO $db): void
{
    $data = [
        'full_name' => Validator::sanitizeString($_POST['full_name'] ?? ''),
        'email'     => Validator::sanitizeString($_POST['email'] ?? ''),
        'phone'     => Validator::sanitizeString($_POST['phone'] ?? ''),
        'gender'    => Validator::sanitizeString($_POST['gender'] ?? ''),
        'address'   => Validator::sanitizeString($_POST['address'] ?? ''),
    ];

    $validator = Validator::make($data)
        ->required('full_name', 'Full name')->max('full_name', 100, 'Full name')
        ->required('email', 'Email')->email('email')
        ->max('address', 500, 'Address');

    if ($validator->fails()) {
        Response::error('Please correct the errors below.', 422, $validator->errors());
    }

    $emailCheck = $db->prepare('SELECT id FROM users WHERE email = :e AND id != :id');
    $emailCheck->execute([':e' => $data['email'], ':id' => Auth::id()]);
    if ($emailCheck->fetch()) {
        Response::error('This email is already in use by another account.', 422, ['email' => 'Already in use.']);
    }

    try {
        $db->prepare(
            'UPDATE users SET full_name = :name, email = :email, phone = :phone, gender = :gender, address = :address WHERE id = :id'
        )->execute([
            ':name' => $data['full_name'], ':email' => $data['email'], ':phone' => $data['phone'] ?: null,
            ':gender' => $data['gender'] ?: null, ':address' => $data['address'] ?: null, ':id' => Auth::id(),
        ]);
    } catch (PDOException $e) {
        error_log('[profile_action update] ' . $e->getMessage());
        Response::error('Could not update profile.', 500);
    }

    // Keep the session's cached display name in sync immediately
    SessionManager::set('user_name', $data['full_name']);
    SessionManager::set('user_email', $data['email']);

    ActivityLog::record(Auth::id(), 'update', 'profile', 'Updated own profile');
    Response::success('Profile updated successfully.');
}

function handlePhoto(PDO $db): void
{
    if (empty($_FILES['profile_photo']['name'])) {
        Response::error('No photo selected.', 400);
    }

    $upload = FileUploader::upload($_FILES['profile_photo'], UPLOAD_PROFILE_PATH, ALLOWED_IMAGE_TYPES);
    if (!$upload['success']) {
        Response::error($upload['message'], 422);
    }

    $stmt = $db->prepare('SELECT profile_photo FROM users WHERE id = :id');
    $stmt->execute([':id' => Auth::id()]);
    $old = $stmt->fetchColumn();

    try {
        $db->prepare('UPDATE users SET profile_photo = :photo WHERE id = :id')
           ->execute([':photo' => $upload['filename'], ':id' => Auth::id()]);
    } catch (PDOException $e) {
        FileUploader::delete($upload['path']);
        error_log('[profile_action photo] ' . $e->getMessage());
        Response::error('Could not update profile photo.', 500);
    }

    if ($old) {
        FileUploader::delete(UPLOAD_PROFILE_PATH . '/' . $old);
    }

    ActivityLog::record(Auth::id(), 'update', 'profile', 'Updated profile photo');
    Response::success('Profile photo updated successfully.');
}
