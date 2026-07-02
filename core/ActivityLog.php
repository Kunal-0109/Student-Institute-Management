<?php
/**
 * ActivityLog
 * ------------------------------------------------------------
 * Lightweight audit trail. Call ActivityLog::record() after any
 * significant action (create/update/delete/login) for accountability.
 */

declare(strict_types=1);

final class ActivityLog
{
    public static function record(?int $userId, string $action, string $module, string $description = ''): void
    {
        try {
            $stmt = Database::connection()->prepare(
                'INSERT INTO activity_logs (user_id, action, module, description, ip_address)
                 VALUES (:user_id, :action, :module, :description, :ip)'
            );
            $stmt->execute([
                ':user_id'     => $userId,
                ':action'      => $action,
                ':module'      => $module,
                ':description' => $description,
                ':ip'          => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (PDOException $e) {
            // Logging must never break the main request flow.
            error_log('[ActivityLog ERROR] ' . $e->getMessage());
        }
    }
}
