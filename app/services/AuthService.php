<?php
declare(strict_types=1);

/**
 * Authentication & Role-Based Authorization Service
 */
final class AuthService
{
    private static ?array $cachedUser = null;

    public static function user(): ?array
    {
        if (self::$cachedUser !== null) {
            return self::$cachedUser;
        }
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            return null;
        }
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'SELECT u.id, u.name, u.email, u.role, u.status, u.created_at,
                        p.bio, p.skill_level, p.xp_points, p.streak_days, p.preferred_language
                 FROM users u
                 LEFT JOIN user_profiles p ON p.user_id = u.id
                 WHERE u.id = :id AND u.status = "active" LIMIT 1'
            );
            $stmt->execute(['id' => (int)$userId]);
            $user = $stmt->fetch();
            if (!$user) {
                self::logout();
                return null;
            }
            self::$cachedUser = $user;
            return $user;
        } catch (Throwable) {
            return null;
        }
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $u = self::user();
        return $u !== null && $u['role'] === 'admin';
    }

    public static function requireAuth(): array
    {
        $u = self::user();
        if ($u === null) {
            View::flash('warning', 'Please log in to access your learning dashboard.');
            View::redirect('/login');
        }
        return $u;
    }

    public static function requireAdmin(): array
    {
        $u = self::requireAuth();
        if ($u['role'] !== 'admin') {
            http_response_code(403);
            View::flash('danger', 'Access denied: Administrator privileges required.');
            View::redirect('/dashboard');
        }
        return $u;
    }

    public static function register(string $name, string $email, string $password): array
    {
        $name = trim($name);
        $email = strtolower(trim($email));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            return ['ok' => false, 'error' => 'Name must be between 2 and 100 characters.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Please enter a valid email address.'];
        }
        if (strlen($password) < 8) {
            return ['ok' => false, 'error' => 'Password must be at least 8 characters long.'];
        }

        $pdo = Database::getInstance();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $check->execute(['email' => $email]);
        if ($check->fetch()) {
            return ['ok' => false, 'error' => 'An account with this email already exists.'];
        }

        // First registered user becomes admin automatically for easy initial deployment
        $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $role = $count === 0 ? 'admin' : 'student';

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role, status) VALUES (:name, :email, :hash, :role, "active")'
            );
            $stmt->execute([
                'name'  => $name,
                'email' => $email,
                'hash'  => $hash,
                'role'  => $role,
            ]);
            $userId = (int)$pdo->lastInsertId();

            $prof = $pdo->prepare(
                'INSERT INTO user_profiles (user_id, bio, skill_level, xp_points) VALUES (:uid, :bio, "beginner", 25)'
            );
            $prof->execute([
                'uid' => $userId,
                'bio' => 'Exploring programming fundamentals on CodeVerse Academy.',
            ]);
            $pdo->commit();

            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            self::$cachedUser = null;

            return ['ok' => true, 'role' => $role];
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('[Register Error] ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Registration failed due to a server error.'];
        }
    }

    public static function attemptLogin(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        if (!Security::checkRateLimit('login', $ip . '|' . $email, 5, 300)) {
            return ['ok' => false, 'error' => 'Too many login attempts. Please wait 5 minutes before trying again.'];
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, password_hash, status FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['ok' => false, 'error' => 'Invalid email or password.'];
        }
        if ($user['status'] !== 'active') {
            return ['ok' => false, 'error' => 'This account is currently suspended.'];
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
            $upd->execute(['h' => $newHash, 'id' => $user['id']]);
        }

        $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute(['id' => $user['id']]);

        Security::clearRateLimit('login', $ip . '|' . $email);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        self::$cachedUser = null;

        return ['ok' => true];
    }

    public static function logout(): void
    {
        self::$cachedUser = null;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }
}
