<?php
declare(strict_types=1);

/**
 * Security Utilities: CSRF, XSS Output Escaping, Rate Limiting, Security Headers
 */
final class Security
{
    public static function applyHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header(
            "Content-Security-Policy: default-src 'self'; " .
            "script-src 'self' 'unsafe-inline'; " .
            "style-src 'self' 'unsafe-inline'; " .
            "img-src 'self' data: blob:; " .
            "frame-src 'self' blob: data:; " .
            "connect-src 'self'; " .
            "font-src 'self' data:; " .
            "object-src 'none'; base-uri 'self'; form-action 'self';"
        );
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function startSecureSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                   || Config::bool('SESSION_SECURE', false);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_set_cookie_params([
            'lifetime' => (int)Config::get('SESSION_LIFETIME', 7200),
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        if (!isset($_SESSION['_initiated'])) {
            session_regenerate_id(true);
            $_SESSION['_initiated'] = time();
        }
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        if (empty($_SESSION['_csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['_csrf_token'], $token);
    }

    public static function e(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function checkRateLimit(string $action, string $identifier, int $maxAttempts = 5, int $decaySeconds = 300): bool
    {
        $key = 'rate_' . hash('sha256', $action . '|' . $identifier);
        $now = time();
        $record = $_SESSION[$key] ?? ['attempts' => 0, 'reset_at' => $now + $decaySeconds];

        if ($now > $record['reset_at']) {
            $record = ['attempts' => 0, 'reset_at' => $now + $decaySeconds];
        }

        if ($record['attempts'] >= $maxAttempts) {
            return false;
        }

        $record['attempts']++;
        $_SESSION[$key] = $record;
        return true;
    }

    public static function clearRateLimit(string $action, string $identifier): void
    {
        $key = 'rate_' . hash('sha256', $action . '|' . $identifier);
        unset($_SESSION[$key]);
    }
}
