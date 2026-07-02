<?php
/**
 * Auth
 * ------------------------------------------------------------
 * Handles login, logout, "who is logged in", and role-based access
 * control (RBAC) guards. All password handling uses PHP's native
 * password_hash()/password_verify() (bcrypt) - never custom hashing.
 */

declare(strict_types=1);

final class Auth
{
    /** Attempt to authenticate a user. Returns true on success. */
    public static function attempt(string $email, string $password): array
    {
        $db = Database::connection();

        $stmt = $db->prepare(
            'SELECT u.id, u.uuid, u.full_name, u.email, u.password_hash, u.status,
                    u.failed_login_attempts, u.locked_until, r.name AS role_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            // Generic message - do not reveal whether the email exists (prevents enumeration)
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }

        // Check account lockout from brute-force protection
        if ($user['locked_until'] !== null && strtotime($user['locked_until']) > time()) {
            $minutesLeft = (int) ceil((strtotime($user['locked_until']) - time()) / 60);
            return ['success' => false, 'message' => "Account temporarily locked. Try again in {$minutesLeft} minute(s)."];
        }

        if ($user['status'] !== 'active') {
            return ['success' => false, 'message' => 'Your account is not active. Please contact the administrator.'];
        }

        if (!password_verify($password, $user['password_hash'])) {
            self::recordFailedAttempt($user['id'], (int) $user['failed_login_attempts']);
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }

        // Successful login: reset failed attempts, rehash if needed, regenerate session
        self::resetFailedAttempts($user['id']);
        self::rehashIfNeeded($user['id'], $password, $user['password_hash']);

        SessionManager::regenerate(); // prevent session fixation

        SessionManager::set('user_id', (int) $user['id']);
        SessionManager::set('user_uuid', $user['uuid']);
        SessionManager::set('user_name', $user['full_name']);
        SessionManager::set('user_email', $user['email']);
        SessionManager::set('user_role', $user['role_name']);

        $db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')
           ->execute([':id' => $user['id']]);

        ActivityLog::record((int) $user['id'], 'login', 'auth', 'User logged in');

        return ['success' => true, 'role' => $user['role_name']];
    }

    private static function recordFailedAttempt(int $userId, int $currentAttempts): void
    {
        $db = Database::connection();
        $attempts = $currentAttempts + 1;

        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
            $lockUntil = (new DateTime())->modify('+' . LOGIN_LOCKOUT_MINUTES . ' minutes')->format('Y-m-d H:i:s');
            $db->prepare('UPDATE users SET failed_login_attempts = :a, locked_until = :l WHERE id = :id')
               ->execute([':a' => $attempts, ':l' => $lockUntil, ':id' => $userId]);
        } else {
            $db->prepare('UPDATE users SET failed_login_attempts = :a WHERE id = :id')
               ->execute([':a' => $attempts, ':id' => $userId]);
        }
    }

    private static function resetFailedAttempts(int $userId): void
    {
        Database::connection()
            ->prepare('UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE id = :id')
            ->execute([':id' => $userId]);
    }

    /** Transparently upgrade old/weak hashes (e.g. if bcrypt cost factor changes). */
    private static function rehashIfNeeded(int $userId, string $plainPassword, string $currentHash): void
    {
        if (password_needs_rehash($currentHash, PASSWORD_BCRYPT, ['cost' => 12])) {
            $newHash = password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 12]);
            Database::connection()
                ->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
                ->execute([':h' => $newHash, ':id' => $userId]);
        }
    }

    public static function logout(): void
    {
        if (self::check()) {
            ActivityLog::record(self::id(), 'logout', 'auth', 'User logged out');
        }
        SessionManager::destroy();
    }

    public static function check(): bool
    {
        return SessionManager::has('user_id');
    }

    public static function id(): ?int
    {
        return SessionManager::get('user_id');
    }

    public static function role(): ?string
    {
        return SessionManager::get('user_role');
    }

    public static function name(): ?string
    {
        return SessionManager::get('user_name');
    }

    public static function email(): ?string
    {
        return SessionManager::get('user_email');
    }

    public static function hasRole(string|array $roles): bool
    {
        $current = self::role();
        if ($current === null) {
            return false;
        }
        $roles = is_array($roles) ? $roles : [$roles];
        return in_array($current, $roles, true);
    }

    /**
     * Guard a page/endpoint to logged-in users only.
     * Redirects to login (HTML pages) or returns 401 JSON (AJAX requests).
     */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            if (self::isAjax()) {
                Response::error('Authentication required. Please log in again.', 401);
            }
            Response::redirect('/modules/auth/login.php?expired=1');
        }
    }

    /** Guard a page/endpoint to specific role(s). Call requireLogin() first or use this which implies it. */
    public static function requireRole(string|array $roles): void
    {
        self::requireLogin();
        if (!self::hasRole($roles)) {
            if (self::isAjax()) {
                Response::error('You do not have permission to perform this action.', 403);
            }
            http_response_code(403);
            require ROOT_PATH . '/includes/403.php';
            exit;
        }
    }

    private static function isAjax(): bool
    {
        return (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest')
            || (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));
    }
}
