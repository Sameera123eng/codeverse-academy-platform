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
        // 'unsafe-inline' is still required: templates use inline style
        // attributes, and the lesson/playground sandbox runs learner code as
        // inline scripts inside a srcdoc iframe, which inherits this policy.
        // Removing it would break the sandbox; extract inline styles and
        // move the sandbox to a separate origin before tightening further.
        // Everything else is locked down (object-src/base-uri/frame-ancestors).
        header(
            "Content-Security-Policy: default-src 'self'; " .
            "script-src 'self' 'unsafe-inline'; " .
            "style-src 'self' 'unsafe-inline'; " .
            "img-src 'self' data: blob:; " .
            "frame-src 'self' blob: data:; " .
            "connect-src 'self'; " .
            "font-src 'self' data:; " .
            "object-src 'none'; base-uri 'self'; form-action 'self'; " .
            "frame-ancestors 'self';"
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

    /**
     * Allowlist sanitizer for lesson explanation_html (rendered raw by
     * design, so it must be safe). Keeps simple formatting tags, strips
     * scripts/styles/iframes/forms, event handlers, style attributes and
     * javascript:/data:/vbscript: URLs. No DOM extension required.
     */
    public static function sanitizeHtml(string $html): string
    {
        $allowed = ['p','br','strong','b','em','i','u','s','ul','ol','li','code','pre',
            'blockquote','h2','h3','h4','h5','a','span','div','table','thead','tbody',
            'tr','th','td','hr','sub','sup','img'];
        $void = ['br','hr','img'];
        // Containers whose whole subtree is dropped, not just the tag.
        $dropContent = ['script','style','iframe','object','embed','form','textarea',
            'select','button','title','head','noscript','template','svg','math','audio','video'];

        $html = preg_replace('/<!--.*?-->/s', '', $html) ?? '';
        $html = preg_replace('/<!\[CDATA\[.*?\]\]>/s', '', $html) ?? '';

        $out = '';
        $stack = [];
        $skipTag = null;
        $skipDepth = 0;
        $offset = 0;
        $pattern = '/<(\/?)([a-zA-Z][a-zA-Z0-9-]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*?)(\/?)>/s';

        $escapeText = static function (string $text): string {
            $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return htmlspecialchars($decoded, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };

        if (preg_match_all($pattern, $html, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as $i => [$tagText, $pos]) {
                if ($skipTag === null && $pos > $offset) {
                    $out .= $escapeText(substr($html, $offset, $pos - $offset));
                }
                $offset = $pos + strlen($tagText);
                $closing = $matches[1][$i][0] === '/';
                $tag = strtolower($matches[2][$i][0]);
                $attrText = $matches[3][$i][0];
                $selfClosing = $matches[4][$i][0] === '/';

                if ($skipTag !== null) {
                    if ($tag === $skipTag) {
                        $skipDepth += $closing ? -1 : 1;
                        if ($skipDepth <= 0) {
                            $skipTag = null;
                        }
                    }
                    continue;
                }
                if (in_array($tag, $dropContent, true)) {
                    if (!$closing && !$selfClosing) {
                        $skipTag = $tag;
                        $skipDepth = 1;
                    }
                    continue;
                }
                if (!in_array($tag, $allowed, true)) {
                    continue; // unwrap: drop the tag, keep its text children
                }
                if ($closing) {
                    if (in_array($tag, $void, true)) {
                        continue;
                    }
                    $idx = array_search($tag, array_reverse($stack, true), true);
                    if ($idx !== false) {
                        while (count($stack) > $idx) {
                            $out .= '</' . array_pop($stack) . '>';
                        }
                    }
                    continue;
                }
                $out .= '<' . $tag . self::sanitizeAttributes($tag, $attrText) . '>';
                if (!in_array($tag, $void, true)) {
                    if ($selfClosing) {
                        $out .= '</' . $tag . '>';
                    } else {
                        $stack[] = $tag;
                    }
                }
            }
        }
        if ($skipTag === null && $offset < strlen($html)) {
            $out .= $escapeText(substr($html, $offset));
        }
        while ($stack !== []) {
            $out .= '</' . array_pop($stack) . '>';
        }
        return $out;
    }

    private static function sanitizeAttributes(string $tag, string $attrText): string
    {
        $allowedAttrs = [
            'a' => ['href', 'title'],
            'img' => ['src', 'alt', 'title'],
            'td' => ['colspan', 'rowspan'],
            'th' => ['colspan', 'rowspan'],
            'ol' => ['start'],
            'li' => ['value'],
            'blockquote' => ['cite'],
            'code' => ['class'], 'pre' => ['class'], 'span' => ['class'],
            'div' => ['class'], 'p' => ['class'],
        ];
        if (!isset($allowedAttrs[$tag])) {
            return '';
        }
        $attrs = [];
        if (preg_match_all('/([a-zA-Z-]+)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/', $attrText, $m, PREG_SET_ORDER)) {
            foreach ($m as $attr) {
                $name = strtolower($attr[1]);
                if (!in_array($name, $allowedAttrs[$tag], true) || isset($attrs[$name])) {
                    continue; // drops on*, style, id, etc.
                }
                $value = trim($attr[2], "\"'");
                $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($name === 'href' || $name === 'cite') {
                    $value = self::sanitizeUrl($value, ['http', 'https', 'mailto']);
                    if ($value === null) {
                        continue;
                    }
                } elseif ($name === 'src') {
                    $value = self::sanitizeUrl($value, ['http', 'https']);
                    if ($value === null) {
                        continue;
                    }
                } elseif (in_array($name, ['colspan', 'rowspan', 'start', 'value'], true)) {
                    if (!preg_match('/^\d{1,3}$/', $value)) {
                        continue;
                    }
                } elseif ($name === 'class') {
                    if (!preg_match('/^[a-zA-Z0-9 _-]+$/', $value)) {
                        continue;
                    }
                }
                $attrs[$name] = $value;
            }
        }
        $out = '';
        foreach ($attrs as $name => $value) {
            $out .= ' ' . $name . '="' . self::e($value) . '"';
        }
        if ($tag === 'a' && isset($attrs['href'])) {
            $out .= ' rel="noopener noreferrer"';
        }
        return $out;
    }

    /** Returns the URL when its scheme is allowed (or it is relative), else null. */
    private static function sanitizeUrl(string $url, array $schemes): ?string
    {
        // Browsers ignore control characters/whitespace inside schemes
        // (e.g. "java\tscript:"); strip them before checking.
        $clean = preg_replace('/[\x00-\x20\x7F]/', '', trim($url)) ?? '';
        if ($clean === '' || str_starts_with($clean, '\\')) {
            return null;
        }
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9+.-]*):/', $clean, $m)) {
            return in_array(strtolower($m[1]), $schemes, true) ? $clean : null;
        }
        return $clean; // relative or protocol-relative URL
    }

    /**
     * Session-based limiter — fallback only, used when the login_attempts
     * table is not available yet (migration not applied). The primary
     * login limiter is server-side in AuthService (DB, keyed by IP+email).
     */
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
