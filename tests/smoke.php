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
 *
 * Phase 4 additions: static route/link/form audit against public/index.php,
 * a rendered-link crawl, every major page GET, form-endpoint existence,
 * Arabic RTL toggle + persistence, and discovery-based (count-agnostic)
 * course/lesson/quiz selection so seed expansion does not break the suite.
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
    GamificationService::displayName('Sameera Khaled ALTASHI') === 'Sameera A.');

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


// ---------- Route / link / form audit helpers ----------
/** @return array<int,array{0:string,1:string}> [method, pattern] from the front controller */
function routeTable(string $root): array
{
    $src = (string)file_get_contents($root . '/public/index.php');
    preg_match_all("/\\\$router->(get|post)\\('([^']+)'/", $src, $m, PREG_SET_ORDER);
    return array_map(static fn($r) => [strtoupper($r[1]), $r[2]], $m);
}

function pathMatchesRoute(array $routes, string $method, string $path): bool
{
    foreach ($routes as [$m, $pattern]) {
        if ($m !== $method) {
            continue;
        }
        $regex = '#^' . preg_replace('#\{[a-zA-Z0-9_]+\}#', '[^/]+', $pattern) . '$#';
        if (preg_match($regex, $path)) {
            return true;
        }
    }
    return false;
}

/** Strip origin, query, fragment and the /index.php front-controller prefix. */
function normalizePath(string $url): string
{
    $path = (string)(parse_url(html_entity_decode($url, ENT_QUOTES, 'UTF-8'), PHP_URL_PATH) ?: '/');
    if ($path === '/index.php') {
        return '/';
    }
    if (str_starts_with($path, '/index.php/')) {
        $path = substr($path, strlen('/index.php'));
    }
    return $path === '' ? '/' : $path;
}

/** @return string[] raw href values */
function extractHrefs(string $html): array
{
    preg_match_all('/<a\s[^>]*href="([^"]+)"/i', $html, $m);
    return $m[1];
}

/** @return array<int,array{0:string,1:string}> [method, raw action] */
function extractForms(string $html): array
{
    preg_match_all('/<form\s[^>]*>/i', $html, $tags);
    $forms = [];
    foreach ($tags[0] as $tag) {
        $method = preg_match('/method="([^"]+)"/i', $tag, $mm) ? strtoupper($mm[1]) : 'GET';
        $action = preg_match('/action="([^"]*)"/i', $tag, $am) ? $am[1] : '';
        $forms[] = [$method, $action];
    }
    return $forms;
}

$routes = routeTable($root);
check('route table parsed from public/index.php (>= 20 routes)', count($routes) >= 20,
    count($routes) . ' routes');

// Static audit: no view may build links/actions from $baseUrl (it omits the
// /index.php front-controller segment and breaks without URL rewriting),
// and every literal View::url('...') target must be a route or route prefix.
$viewFiles = array_merge(
    glob($root . '/app/views/layouts/*.php') ?: [],
    glob($root . '/app/views/pages/*.php') ?: []
);
$baseUrlLinks = [];
$badUrlTargets = [];
$urlTargetCount = 0;
foreach ($viewFiles as $viewFile) {
    $src = (string)file_get_contents($viewFile);
    if (preg_match_all('/Security::e\(\$baseUrl\)\s*\?>\//', $src, $mm)) {
        $baseUrlLinks[] = basename($viewFile) . ' x' . count($mm[0]);
    }
    preg_match_all("/View::url\\('([^']*)'/", $src, $mm);
    foreach ($mm[1] as $literal) {
        $urlTargetCount++;
        // Exact/dynamic match (e.g. /course/python vs /course/{slug}), or a
        // prefix literal that is concatenated with a slug/id (/course/ . $slug).
        $ok = pathMatchesRoute($routes, 'GET', $literal)
            || pathMatchesRoute($routes, 'POST', $literal);
        if (!$ok) {
            foreach ($routes as [, $pattern]) {
                if (str_starts_with($pattern, rtrim($literal, '/') . '/')) {
                    $ok = true;
                    break;
                }
            }
        }
        if (!$ok) {
            $badUrlTargets[] = basename($viewFile) . ': ' . $literal;
        }
    }
}
check('static audit: no $baseUrl-built links/actions in views', $baseUrlLinks === [],
    implode(', ', $baseUrlLinks));
check("static audit: all {$urlTargetCount} View::url() targets match a route",
    $badUrlTargets === [], implode(', ', $badUrlTargets));

// Phase 5 static audit: editor upgrade + instantly graded exercises.
$sandboxJs = (string)file_get_contents($root . '/public/assets/js/sandbox.js');
$themeCss = (string)file_get_contents($root . '/public/assets/css/theme.css');
$lessonView = (string)file_get_contents($root . '/app/views/pages/lesson.php');
$schemaSql = (string)file_get_contents($root . '/database/schema.sql');
$seedSql = (string)file_get_contents($root . '/database/seed.sql');
check('editor: enhanceEditor + gutter + highlight overlay in sandbox.js',
    str_contains($sandboxJs, 'function enhanceEditor')
    && str_contains($sandboxJs, 'cv-editor-gutter')
    && str_contains($sandboxJs, 'cv-editor-highlight'));
check('editor: Tab indent, auto-close and Ctrl/Cmd+Enter handling present',
    str_contains($sandboxJs, "event.key === 'Tab'")
    && str_contains($sandboxJs, 'pairs[event.key]')
    && str_contains($sandboxJs, "event.key === 'Enter'"));
check('editor: CSS keeps editor LTR and mobile-safe',
    str_contains($themeCss, '[dir="rtl"] .cv-editor')
    && str_contains($themeCss, '.cv-editor-gutter'));
check('exercises: lesson view renders exercise box, check button, hint/solution details',
    str_contains($lessonView, 'id="exerciseBox"')
    && str_contains($lessonView, 'id="btnCheckExercise"')
    && str_contains($lessonView, 'exercise_hint')
    && str_contains($lessonView, 'exercise_solution'));
check('exercises: schema has exercise columns and check-type enum',
    str_contains($schemaSql, '`exercise_prompt`')
    && str_contains($schemaSql, "`exercise_check_type` ENUM('output','contains','code_contains')"));
check('exercises: seed attaches 12 exercises and migration 003 exists',
    substr_count($seedSql, 'l.exercise_prompt =') === 12
    && is_file($root . '/database/migrations/003_exercises.sql'));
check('exercises: grading logic covers output/contains/code_contains',
    str_contains($sandboxJs, 'function gradeExercise')
    && str_contains($sandboxJs, "'code_contains'")
    && str_contains($sandboxJs, "'contains'"));

// ---------- HTTP checks ----------
$client = new SmokeClient();

// Discover seed ids instead of assuming them (seed content is expanding):
// first published lesson + first quiz that has questions, when DB is reachable.
$lessonId = 1;
$quizId = 1;
if (getenv('DB_USERNAME')) {
    try {
        $pdo0 = new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '3306',
                getenv('DB_DATABASE') ?: 'codeverse_db'),
            getenv('DB_USERNAME'), getenv('DB_PASSWORD') ?: '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $lessonId = (int)($pdo0->query(
            'SELECT id FROM lessons WHERE is_published = 1 ORDER BY id LIMIT 1'
        )->fetchColumn() ?: 1);
        $quizId = (int)($pdo0->query(
            'SELECT q.id FROM quizzes q INNER JOIN quiz_questions qq ON qq.quiz_id = q.id
             GROUP BY q.id ORDER BY q.id LIMIT 1'
        )->fetchColumn() ?: 1);
    } catch (Throwable) {
        // fall back to id 1; the DB section below reports reachability
    }
}

$pages = [
    '/' => 'CodeVerse',
    '/courses' => 'Programming Courses',
    '/playground' => 'Playground',
    '/glossary' => 'Glossary',
    '/about' => 'About',
    '/verify' => 'Certificate Verification',
    '/login' => 'Log In',
    '/register' => 'Create',
    '/leaderboard' => 'Leaderboard',
];
$home = null;
$bodies = [];
foreach ($pages as $path => $marker) {
    $r = $client->request('GET', $base . $path);
    $bodies[$path] = $r['body'];
    if ($path === '/') {
        $home = $r;
    }
    check("GET {$path} -> 200 with expected content",
        $r['status'] === 200 && str_contains($r['body'], $marker),
        "status {$r['status']}");
}
check('courses page lists at least one course (count-agnostic)',
    substr_count($bodies['/courses'], 'course-card') >= 1);
check('home page links to at least one course (count-agnostic)',
    preg_match('#/course/[a-z0-9-]+#', $bodies['/']) === 1);
check('glossary lists at least one term (count-agnostic)',
    substr_count($bodies['/glossary'], 'gloss-card') >= 1);

// Course detail -> first lesson + quiz, discovered from rendered links.
$coursePath = null;
foreach (extractHrefs($bodies['/courses']) as $href) {
    $p = normalizePath($href);
    if (preg_match('#^/course/[a-z0-9-]+$#', $p)) {
        $coursePath = $p;
        break;
    }
}
check('a course detail link is discoverable from /courses', $coursePath !== null);
$lessonPath = null;
$quizPath = '/quiz/' . $quizId;
if ($coursePath !== null) {
    $r = $client->request('GET', $base . $coursePath);
    $bodies[$coursePath] = $r['body'];
    check("GET {$coursePath} -> 200", $r['status'] === 200, "status {$r['status']}");
    foreach (extractHrefs($r['body']) as $href) {
        $p = normalizePath($href);
        if ($lessonPath === null && preg_match('#^/learn/[a-z0-9-]+/[a-z0-9-]+$#', $p)) {
            $lessonPath = $p;
        }
        if (preg_match('#^/quiz/\d+$#', $p)) {
            $quizPath = $p;
        }
    }
}
check('a lesson link is discoverable from the course page', $lessonPath !== null);
if ($lessonPath !== null) {
    $r = $client->request('GET', $base . $lessonPath);
    $bodies[$lessonPath] = $r['body'];
    check("GET {$lessonPath} -> 200", $r['status'] === 200, "status {$r['status']}");
}
$r = $client->request('GET', $base . $quizPath);
$bodies[$quizPath] = $r['body'];
check("GET {$quizPath} -> 200 with a quiz form",
    $r['status'] === 200 && str_contains($r['body'], 'quiz-form'), "status {$r['status']}");

$r = $client->request('GET', $base . '/no-such-page-xyz');
check('GET unknown route -> 404 page', $r['status'] === 404
    && str_contains($r['body'], '404'), "status {$r['status']}");
foreach (['/dashboard', '/admin'] as $path) {
    $r = $client->request('GET', $base . $path);
    check("GET {$path} unauthenticated redirects to login", $r['status'] === 302,
        "status {$r['status']}");
}

// Rendered-link crawl: every same-origin <a href> on the pages above must
// resolve to a real route and not 404/5xx (302 to login is fine).
$origin = preg_replace('#(/index\.php)?$#', '', $base);
$seen = [];
$broken = [];
foreach ($bodies as $html) {
    foreach (extractHrefs($html) as $href) {
        $href = html_entity_decode($href, ENT_QUOTES, 'UTF-8');
        if (!str_starts_with($href, '/') || str_starts_with($href, '//')) {
            continue;
        }
        $path = normalizePath($href);
        if (isset($seen[$path]) || preg_match('#\.(css|js|png|jpg|svg|ico)$#', $path)) {
            continue;
        }
        $seen[$path] = true;
        if (!pathMatchesRoute($routes, 'GET', $path)) {
            $broken[] = $path . ' (no GET route)';
            continue;
        }
        $r = $client->request('GET', $origin . $href);
        if ($r['status'] === 404 || $r['status'] >= 500 || $r['status'] === 0) {
            $broken[] = $path . ' -> ' . $r['status'];
        }
    }
}
check('link crawl: ' . count($seen) . ' unique rendered links, none broken',
    $broken === [] && count($seen) >= 10, implode(', ', $broken));

// Every rendered form must point at a route that exists for its method.
$formCount = 0;
$badForms = [];
foreach ($bodies as $html) {
    foreach (extractForms($html) as [$method, $action]) {
        $formCount++;
        $path = normalizePath($action === '' ? '/' : $action);
        if (!pathMatchesRoute($routes, $method, $path)) {
            $badForms[] = $method . ' ' . $path;
        }
    }
}
check("form audit: all {$formCount} rendered forms target existing routes",
    $badForms === [] && $formCount >= 4, implode(', ', $badForms));

// POST endpoints exist (auth/CSRF rejection is fine, 404 is not).
$anon = new SmokeClient();
foreach (['/api/progress/toggle', '/api/bookmark/toggle', '/api/notes/save'] as $endpoint) {
    $r = $anon->request('POST', $base . $endpoint, null, ['lesson_id' => $lessonId]);
    check("POST {$endpoint} unauthenticated -> 401 (endpoint exists)",
        $r['status'] === 401, "status {$r['status']}");
}
foreach (['/dashboard/profile', '/admin/courses/create', '/admin/courses/toggle',
          '/admin/lessons/create', '/admin/users/role'] as $endpoint) {
    $r = $anon->request('POST', $base . $endpoint, ['_csrf' => 'x']);
    check("POST {$endpoint} unauthenticated redirects (endpoint exists)",
        $r['status'] === 302, "status {$r['status']}");
}

// Static assets referenced by the layout resolve, and RTL CSS ships.
if (preg_match('/<link rel="stylesheet" href="([^"]+)"/', $home['body'], $am)) {
    $r = $client->request('GET', $origin . html_entity_decode($am[1], ENT_QUOTES, 'UTF-8'));
    check('theme.css -> 200 and contains [dir="rtl"] rules',
        $r['status'] === 200 && str_contains($r['body'], '[dir="rtl"]'),
        "status {$r['status']}");
} else {
    check('theme.css link present in layout', false);
}

// Arabic RTL toggle: ?lang=ar switches dir/lang + chrome, persists via
// cookie/session on later requests, ?lang=en switches back, junk is ignored.
$rtl = new SmokeClient();
$r = $rtl->request('GET', $base . '/?lang=ar');
$setCookie = implode(' ', $r['headers']['set-cookie'] ?? []);
check('GET /?lang=ar -> lang=ar dir=rtl with Arabic nav',
    $r['status'] === 200 && str_contains($r['body'], 'lang="ar"')
    && str_contains($r['body'], 'dir="rtl"') && str_contains($r['body'], 'الرئيسية'),
    "status {$r['status']}");
check('?lang=ar persists choice in cv_lang cookie', str_contains($setCookie, 'cv_lang=ar'));
$r = $rtl->request('GET', $base . '/courses');
check('Arabic RTL persists on next page without ?lang',
    str_contains($r['body'], 'dir="rtl"') && str_contains($r['body'], 'دورات ومسارات البرمجة'));
$r = $rtl->request('GET', $base . '/login');
check('Arabic login chrome renders', str_contains($r['body'], 'تسجيل الدخول'));
$r = $rtl->request('GET', $base . '/?lang=en');
check('GET /?lang=en -> lang=en dir=ltr with English nav',
    str_contains($r['body'], 'lang="en"') && str_contains($r['body'], 'dir="ltr"')
    && str_contains($r['body'], '>Home<'));
$r = $rtl->request('GET', $base . '/courses');
check('English choice persists on next page', str_contains($r['body'], 'dir="ltr"'));
$fresh = new SmokeClient();
$r = $fresh->request('GET', $base . '/?lang=xx');
check('invalid ?lang is ignored (English default)',
    str_contains($r['body'], 'lang="en"') && str_contains($r['body'], 'dir="ltr"'));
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

// Complete the discovered lesson with a spoofed course_id: server must derive it.
$r = $client->request('POST', $base . '/api/progress/toggle', null,
    ['_csrf' => $csrf, 'lesson_id' => $lessonId, 'course_id' => 999999]);
$data = json_decode($r['body'], true);
check('lesson complete grants +25 XP once (spoofed course_id ignored)',
    ($data['ok'] ?? false) === true && ($data['xp_awarded'] ?? null) === 25, $r['body']);
$client->request('POST', $base . '/api/progress/toggle', null, ['_csrf' => $csrf, 'lesson_id' => $lessonId]);
$r = $client->request('POST', $base . '/api/progress/toggle', null, ['_csrf' => $csrf, 'lesson_id' => $lessonId]);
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
             WHERE q.quiz_id = ' . $quizId
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $answers[$row['qid']] = $row['oid'];
        }
        $r = $client->request('GET', $base . '/quiz/' . $quizId);
        $form = ['_csrf' => csrfFrom($r['body']), 'answers' => $answers];
        $r = $client->request('POST', $base . '/quiz/' . $quizId, $form);
        check('quiz first pass grants +50 XP', str_contains($r['body'], '+50 XP earned'));
        $r = $client->request('GET', $base . '/quiz/' . $quizId);
        $form['_csrf'] = csrfFrom($r['body']);
        $r = $client->request('POST', $base . '/quiz/' . $quizId, $form);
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
