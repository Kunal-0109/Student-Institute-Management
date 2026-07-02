<?php
/**
 * settings_action.php — Persists key-value settings via upsert.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::requireRole('admin');

$db = Database::connection();
$action = $_GET['action'] ?? '';

if ($action !== 'save') {
    Response::error('Unknown action.', 400);
}
Csrf::verifyRequest();

// Allow-list of editable setting keys - prevents arbitrary key injection
$allowedKeys = ['site_name', 'academic_year', 'timezone', 'max_upload_size_mb', 'maintenance_mode'];

$validator = Validator::make($_POST)
    ->required('site_name', 'Institution name')->max('site_name', 150, 'Institution name')
    ->required('academic_year', 'Academic year')
    ->numeric('max_upload_size_mb', 'Max upload size');

if ($validator->fails()) {
    Response::error('Please correct the errors below.', 422, $validator->errors());
}

try {
    $stmt = $db->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    foreach ($allowedKeys as $key) {
        if (isset($_POST[$key])) {
            $value = Validator::sanitizeString((string) $_POST[$key]);
            $stmt->execute([':k' => $key, ':v' => $value]);
        }
    }
} catch (PDOException $e) {
    error_log('[settings_action save] ' . $e->getMessage());
    Response::error('Could not save settings.', 500);
}

ActivityLog::record(Auth::id(), 'update', 'settings', 'Updated application settings');
Response::success('Settings saved successfully.');
