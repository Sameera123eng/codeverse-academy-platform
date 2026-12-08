<?php
declare(strict_types=1);

/**
 * CodeVerse Academy smoke tests.
 *
 * Usage:
 *   1. Import database/schema.sql + database/seed.sql (fresh install), or
 *      apply database/migrations/001_gamification.sql to an older database.
 *   2. Start the app, e.g.:  php -S 127.0.0.1:8099 -t .
 *      with DB_* environment variables pointing at your database.
 *   3. Run:  php tests/smoke.php
 *      Optional env: SMOKE_BASE_URL (default http://127.0.0.1:8099/index.php)
 *      DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME/DB_PASSWORD enable the
 *      quiz-XP check (it reads the correct option ids from the database).
 *
 * Exits 0 when every check passes, 1 otherwise. Creates one throwaway
 * test user per run.
 */

$root = dirname(__DIR__);
require_once $root . '/app/config/config.php';
require_once $root . '/app/core/Security.php';
require_once $root . '/app/services/GamificationService.php';

$base = rtrim(getenv('SMOKE_BASE_URL') ?: 'http://127.0.0.1:8099/index.php', '/');
$pass = 0;
$fail = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS  {$name}\n";
    } else {
        $fail++;
        echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

/** Minimal HTTP client with a cookie jar (no curl extension needed). */
final class SmokeClient
{
    public array $cookies = [];

    public function request(string $method, string $url, ?array $form = null, ?array $json = null): array
    {
        $headers = [];
        $content = null;
        if ($json !== null) {
            $content = json_encode($json);
            $headers[] = 'Content-Type: application/json';
        } elseif ($form !== null) {
            $content = http_build_query($form);
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        if ($this->cookies !== []) {
            $pairs = [];
            foreach ($this->cookies as $k => $v) {
                $pairs[] = $k . '=' . $v;
            }
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }
        $ctx = stream_context_create(['http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $content,
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 15,
        ]]);
        $body = @file_get_contents($url, false, $ctx);
        $status = 0;
        $responseHeaders = [];
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+ (\d+)#', $line, $m)) {
                $status = (int)$m[1];
            } elseif (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $responseHeaders[strtolower(trim($k))][] = trim($v);
                if (strtolower(trim($k)) === 'set-cookie'
                    && preg_match('/^([^=]+)=([^;]*)/', trim($v), $cm)) {
                    if ($cm[2] === '' || $cm[2] === 'deleted') {
                        unset($this->cookies[$cm[1]]);
                    } else {
                        $this->cookies[$cm[1]] = $cm[2];
                    }
                }
            }
        }
        return ['status' => $status, 'body' => (string)$body, 'headers' => $responseHeaders];
    }
}

function csrfFrom(string $html): string
{
    return preg_match('/name="csrf-token" content="([^"]+)"/', $html, $m) ? $m[1] : '';
}

// ---------- Unit checks ----------
$dirty = '<p onclick="x()">Hi <strong>there</strong></p><script>alert(1)</script>'
    . '<a href="javascript:alert(1)">bad</a> <a href="https://example.com">ok</a>'
    . '<img src="x" onerror="alert(1)"><iframe src="https://evil.example"></iframe>';
$clean = Security::sanitizeHtml($dirty);
check('sanitizer strips script/iframe/event handlers/javascript: URLs',
    !str_contains($clean, '<script') && !str_contains($clean, '<iframe')
    && !str_contains($clean, 'onclick') && !str_contains($clean, 'onerror')
    && !str_contains($clean, 'javascript:'));
check('sanitizer keeps allowed formatting and safe links',
    str_contains($clean, '<strong>there</strong>') && str_contains($clean, 'href="https://example.com"'));

check('level thresholds (0 XP = L1, 100 = L2, 250 = L3)',
    GamificationService::levelInfo(0)['level'] === 1
    && GamificationService::levelInfo(99)['level'] === 1
    && GamificationService::levelInfo(100)['level'] === 2
    && GamificationService::levelInfo(250)['level'] === 3);
check('leaderboard display name is privacy-safe',
    GamificationService::displayName('Sameera Khaled Altashi') === 'Sameera A.');

$tmpEnv = tempnam(sys_get_temp_dir(), 'cv_env_');
file_put_contents($tmpEnv, "SMOKE_CFG=file_value\nSMOKE_ZERO=5\n");
Config::load($tmpEnv);
putenv('SMOKE_CFG=env_value');
putenv('SMOKE_ZERO=0');
check('config: environment wins over .env file', Config::get('SMOKE_CFG') === 'env_value');
check('config: "0" is respected, not replaced by default', Config::get('SMOKE_ZERO', 'fallback') === '0');
putenv('SMOKE_CFG');
putenv('SMOKE_ZERO');
@unlink($tmpEnv);

// ---------- HTTP checks ----------
$client = new SmokeClient();
$pages = [
    '/' => 'CodeVerse',
    '/courses' => 'Master Python',
    '/learn/python/python-functions-and-fstrings' => 'Functions',
    '/playground' => 'Playground',
    '/quiz/1' => 'Python Fundamentals',
    '/login' => 'Log In',
    '/register' => 'Create',
    '/leaderboard' => 'Leaderboard',
];
$home = null;
foreach ($pages as $path => $marker) {
    $r = $client->request('GET', $base . $path);
    if ($path === '/') {
        $home = $r;
    }
    check("GET {$path} -> 200 with expected content",
        $r['status'] === 200 && str_contains($r['body'], $marker),
        "status {$r['status']}");
}
$csp = implode(' ', $home['headers']['content-security-policy'] ?? []);
check('CSP has object-src none, base-uri self, frame-ancestors',
    str_contains($csp, "object-src 'none'") && str_contains($csp, "base-uri 'self'")
    && str_contains($csp, "frame-ancestors 'self'"), $csp);

$r = $client->request('GET', $base . '/logout');
check('GET /logout is not a route (POST only)', $r['status'] === 404, "status {$r['status']}");

$r = $client->request('GET', $base . '/api/search?q=' . urlencode('Python'));
$search = json_decode($r['body'], true);
$lessonHit = null;
foreach ($search['results'] ?? [] as $item) {
    if (($item['type'] ?? '') === 'Lesson') {
        $lessonHit = $item;
        break;
    }
}
check('/api/search lesson results have real title and URL',
    $lessonHit !== null && ($lessonHit['title'] ?? '') !== ''
    && str_contains($lessonHit['url'] ?? '', '/learn/'),
    json_encode($lessonHit));

// Register a throwaway user, then exercise gamification.
$email = 'smoke_' . time() . '_' . random_int(100, 999) . '@example.test';
$password = 'SmokeTest123!';
$r = $client->request('GET', $base . '/register');
$csrf = csrfFrom($r['body']);
$r = $client->request('POST', $base . '/register', [
    '_csrf' => $csrf, 'name' => 'Smoke Tester', 'email' => $email,
    'password' => $password, 'password_confirm' => $password,
]);
check('register redirects to dashboard', $r['status'] === 302, "status {$r['status']}");

$r = $client->request('GET', $base . '/dashboard');
check('dashboard shows level, daily goal and streak',
    $r['status'] === 200 && str_contains($r['body'], 'Level ')
    && str_contains($r['body'], 'Daily goal') && str_contains($r['body'], 'Current streak'));
$csrf = csrfFrom($r['body']);

// Complete lesson 1 with a spoofed course_id: server must derive it.
$r = $client->request('POST', $base . '/api/progress/toggle', null,
    ['_csrf' => $csrf, 'lesson_id' => 1, 'course_id' => 999999]);
$data = json_decode($r['body'], true);
check('lesson complete grants +25 XP once (spoofed course_id ignored)',
    ($data['ok'] ?? false) === true && ($data['xp_awarded'] ?? null) === 25, $r['body']);
$client->request('POST', $base . '/api/progress/toggle', null, ['_csrf' => $csrf, 'lesson_id' => 1]);
$r = $client->request('POST', $base . '/api/progress/toggle', null, ['_csrf' => $csrf, 'lesson_id' => 1]);
$data = json_decode($r['body'], true);
check('un-complete + re-complete grants no extra XP',
    ($data['ok'] ?? false) === true && ($data['xp_awarded'] ?? null) === 0, $r['body']);

foreach (['/api/progress/toggle', '/api/bookmark/toggle', '/api/notes/save'] as $endpoint) {
    $r = $client->request('POST', $base . $endpoint, null,
        ['_csrf' => $csrf, 'lesson_id' => 999999, 'note_text' => 'x']);
    check("{$endpoint} rejects nonexistent lesson (404)", $r['status'] === 404, "status {$r['status']}");
}

// Quiz XP once (needs DB access to know the correct options).
$dbUser = getenv('DB_USERNAME');
if ($dbUser) {
    try {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '3306',
                getenv('DB_DATABASE') ?: 'codeverse_db'),
            $dbUser, getenv('DB_PASSWORD') ?: '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $answers = [];
        $rows = $pdo->query(
            'SELECT q.id AS qid, o.id AS oid FROM quiz_questions q
             INNER JOIN quiz_options o ON o.question_id = q.id AND o.is_correct = 1
             WHERE q.quiz_id = 1'
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $answers[$row['qid']] = $row['oid'];
        }
        $r = $client->request('GET', $base . '/quiz/1');
        $form = ['_csrf' => csrfFrom($r['body']), 'answers' => $answers];
        $r = $client->request('POST', $base . '/quiz/1', $form);
        check('quiz first pass grants +50 XP', str_contains($r['body'], '+50 XP earned'));
        $r = $client->request('GET', $base . '/quiz/1');
        $form['_csrf'] = csrfFrom($r['body']);
        $r = $client->request('POST', $base . '/quiz/1', $form);
        check('quiz re-pass grants no extra XP', str_contains($r['body'], 'already earned'));
        // Streak transitions on the smoke user.
        $uid = (int)$pdo->query('SELECT id FROM users WHERE email = ' . $pdo->quote($email))->fetchColumn();
        $pdo->exec("UPDATE user_profiles SET streak_days = 3, longest_streak = 3,
                    last_activity_date = CURDATE() - INTERVAL 1 DAY WHERE user_id = {$uid}");
        check('streak increments after yesterday activity',
            GamificationService::recordActivity($pdo, $uid) === 4);
        check('streak unchanged on same-day activity',
            GamificationService::recordActivity($pdo, $uid) === 4);
        $pdo->exec("UPDATE user_profiles SET last_activity_date = CURDATE() - INTERVAL 3 DAY WHERE user_id = {$uid}");
        check('streak resets after a gap', GamificationService::recordActivity($pdo, $uid) === 1);
    } catch (Throwable $e) {
        check('quiz XP check (DB reachable)', false, $e->getMessage());
    }
} else {
    echo "SKIP  quiz XP check (set DB_USERNAME etc. to enable)\n";
}

$r = $client->request('GET', $base . '/leaderboard');
check('leaderboard shows display name, never the email',
    str_contains($r['body'], 'Smoke T.') && !str_contains($r['body'], $email));

// Logout requires POST + CSRF.
$r = $client->request('POST', $base . '/logout', ['_csrf' => 'wrong']);
$r2 = $client->request('GET', $base . '/dashboard');
check('POST /logout with bad CSRF does not log out', $r2['status'] === 200);
$csrf = csrfFrom($r2['body']);
$client->request('POST', $base . '/logout', ['_csrf' => $csrf]);
$r = $client->request('GET', $base . '/dashboard');
check('POST /logout with CSRF logs out', $r['status'] === 302, "status {$r['status']}");

// Server-side login rate limiting: fresh cookies every attempt, so a
// session-based counter would never trigger — the DB counter must.
$victim = 'ratelimit_' . time() . '@example.test';
$blocked = false;
for ($i = 1; $i <= 6; $i++) {
    $fresh = new SmokeClient();
    $r = $fresh->request('GET', $base . '/login');
    $fresh->request('POST', $base . '/login', [
        '_csrf' => csrfFrom($r['body']), 'email' => $victim, 'password' => 'wrong-password',
    ]);
    $r = $fresh->request('GET', $base . '/login');
    if (str_contains($r['body'], 'Too many login attempts')) {
        $blocked = true;
        break;
    }
}
check('login rate limit triggers server-side (fresh cookies each attempt)', $blocked);

echo "\n{$pass} passed, {$fail} failed\n";
exit($fail === 0 ? 0 : 1);
