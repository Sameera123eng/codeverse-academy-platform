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
                        p.bio, p.skill_level, p.xp_points, p.streak_days, p.preferred_language,
                        p.daily_xp_goal, p.last_activity_date, p.longest_streak,
                        p.xp_today, p.xp_today_date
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
            // Migration 001 not applied yet: fall back to the pre-gamification
            // columns so existing users are not logged out.
            try {
                $stmt = Database::getInstance()->prepare(
                    'SELECT u.id, u.name, u.email, u.role, u.status, u.created_at,
                            p.bio, p.skill_level, p.xp_points, p.streak_days, p.preferred_language
                     FROM users u
                     LEFT JOIN user_profiles p ON p.user_id = u.id
                     WHERE u.id = :id AND u.status = "active" LIMIT 1'
                );
                $stmt->execute(['id' => (int)$userId]);
                $user = $stmt->fetch();
                if ($user) {
                    self::$cachedUser = $user;
                    return $user;
                }
            } catch (Throwable) {
            }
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

        // The first registered user becomes admin ONLY when the operator
        // explicitly opts in with ALLOW_FIRST_ADMIN=1 (default off), so a
        // fresh public deploy cannot be claimed by whoever registers first.
        // Turn it on for the first registration, then turn it off again.
        $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $role = ($count === 0 && Config::bool('ALLOW_FIRST_ADMIN', false)) ? 'admin' : 'student';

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
                'INSERT INTO user_profiles (user_id, bio, skill_level, xp_points, xp_today, xp_today_date)
                 VALUES (:uid, :bio, "beginner", 25, 25, CURDATE())'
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

    private const LOGIN_MAX_FAILURES = 5;
    private const LOGIN_WINDOW_SECONDS = 300;
    // Verified against when the email does not exist, so response timing
    // does not reveal whether an account is registered.
    private const DUMMY_HASH = '$2y$10$1TBlUA7RNh9vnXLy6A90wuPzqvLn01aE6WmKT7AR.TgZmBte0CiQS';

    public static function attemptLogin(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $pdo = Database::getInstance();

        if (self::loginRateLimited($pdo, $ip, $email)) {
            return ['ok' => false, 'error' => 'Too many login attempts. Please wait 5 minutes before trying again.'];
        }

        $stmt = $pdo->prepare('SELECT id, password_hash, status FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        $passwordOk = password_verify($password, $user['password_hash'] ?? self::DUMMY_HASH);
        if (!$user || !$passwordOk) {
            self::recordLoginAttempt($pdo, $ip, $email, false);
            return ['ok' => false, 'error' => 'Invalid email or password.'];
        }
        if ($user['status'] !== 'active') {
            self::recordLoginAttempt($pdo, $ip, $email, false);
            return ['ok' => false, 'error' => 'This account is currently suspended.'];
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
            $upd->execute(['h' => $newHash, 'id' => $user['id']]);
        }

        $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute(['id' => $user['id']]);

        self::recordLoginAttempt($pdo, $ip, $email, true);
        Security::clearRateLimit('login', $ip . '|' . $email);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        self::$cachedUser = null;

        return ['ok' => true];
    }

    /**
     * Server-side login rate limiting keyed by IP + email (login_attempts
     * table). Clearing cookies does not reset it. If the table is missing
     * (migration not applied yet), falls back to the session limiter.
     */
    private static function loginRateLimited(PDO $pdo, string $ip, string $email): bool
    {
        try {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM login_attempts
                 WHERE ip_address = :ip AND email = :email AND success = 0
                   AND attempted_at > (NOW() - INTERVAL :window SECOND)'
            );
            $stmt->bindValue('ip', $ip);
            $stmt->bindValue('email', $email);
            $stmt->bindValue('window', self::LOGIN_WINDOW_SECONDS, PDO::PARAM_INT);
            $stmt->execute();
            return (int)$stmt->fetchColumn() >= self::LOGIN_MAX_FAILURES;
        } catch (Throwable) {
            return !Security::checkRateLimit('login', $ip . '|' . $email, self::LOGIN_MAX_FAILURES, self::LOGIN_WINDOW_SECONDS);
        }
    }

    private static function recordLoginAttempt(PDO $pdo, string $ip, string $email, bool $success): void
    {
        try {
            $pdo->prepare(
                'INSERT INTO login_attempts (ip_address, email, success) VALUES (:ip, :email, :ok)'
            )->execute(['ip' => $ip, 'email' => $email, 'ok' => $success ? 1 : 0]);
            if ($success) {
                $pdo->prepare(
                    'DELETE FROM login_attempts WHERE ip_address = :ip AND email = :email AND success = 0'
                )->execute(['ip' => $ip, 'email' => $email]);
            }
            // Opportunistic prune so the table cannot grow unbounded.
            $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
        } catch (Throwable) {
            // Table not migrated yet; session fallback already counted it.
        }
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
