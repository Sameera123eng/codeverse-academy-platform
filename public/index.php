<?php
declare(strict_types=1);

/**
 * CodeVerse Academy — Front Controller Entry Point
 * Originally built by Sameera & Marwa, re-engineered into a full-stack interactive learning platform.
 */

$rootDir = dirname(__DIR__);
require_once $rootDir . '/app/config/config.php';
Config::load($rootDir . '/.env');

$isDebug = Config::bool('APP_DEBUG', false);
ini_set('display_errors', $isDebug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', $rootDir . '/storage/logs/php_errors.log');
error_reporting(E_ALL);

require_once $rootDir . '/app/core/Security.php';
require_once $rootDir . '/app/core/Database.php';
require_once $rootDir . '/app/core/Router.php';
require_once $rootDir . '/app/core/View.php';
require_once $rootDir . '/app/services/AuthService.php';
require_once $rootDir . '/app/services/GamificationService.php';
require_once $rootDir . '/app/services/CodeExecutionService.php';
require_once $rootDir . '/app/models/CourseRepository.php';
require_once $rootDir . '/app/controllers/HomeController.php';
require_once $rootDir . '/app/controllers/AuthController.php';
require_once $rootDir . '/app/controllers/DashboardController.php';
require_once $rootDir . '/app/controllers/AdminController.php';
require_once $rootDir . '/app/controllers/ExecuteController.php';

Security::applyHeaders();

// Real in-browser execution (Pyodide for Python, sql.js for SQL) loads
// pinned WASM runtimes from cdn.jsdelivr.net, and sandbox.js runs them
// in blob: Web Workers so a runaway program can be terminated. That
// needs a wider CSP than Security::applyHeaders() sends, so on the two
// page families that host the sandbox (playground + lessons) the CSP
// header is replaced with the same policy plus exactly:
//   script-src  + 'wasm-unsafe-eval' https://cdn.jsdelivr.net
//   connect-src + https://cdn.jsdelivr.net   (fetch .wasm/packages)
//   worker-src  'self' blob:
// Everywhere else the stricter Security.php policy stands. Keep this
// in sync with Security::applyHeaders(); ideally the widened policy
// moves into Security.php itself in a later cleanup.
$cvRouteParam = $_GET['route'] ?? null;
$cvPath = is_string($cvRouteParam) && $cvRouteParam !== ''
    ? '/' . ltrim($cvRouteParam, '/')
    : (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (!headers_sent() && preg_match('#/(playground|learn)(/|$)#', $cvPath) === 1) {
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "script-src 'self' 'unsafe-inline' 'wasm-unsafe-eval' https://cdn.jsdelivr.net; " .
        "style-src 'self' 'unsafe-inline'; " .
        "img-src 'self' data: blob:; " .
        "frame-src 'self' blob: data:; " .
        "connect-src 'self' https://cdn.jsdelivr.net; " .
        "worker-src 'self' blob:; " .
        "font-src 'self' data:; " .
        "object-src 'none'; base-uri 'self'; form-action 'self'; " .
        "frame-ancestors 'self';"
    );
}
unset($cvRouteParam, $cvPath);
Security::startSecureSession();

$router = new Router();

// Public Pages
$router->get('/', [HomeController::class, 'index']);
$router->get('/courses', [HomeController::class, 'courses']);
// Legacy slug: course 7 was 'html-css', now 'html' (CSS is its own course).
$legacyHtmlCss = static function (): void {
    http_response_code(301);
    header('Location: ' . View::url('/course/html'));
    exit;
};
$router->get('/course/html-css', $legacyHtmlCss);
$router->get('/courses/html-css', $legacyHtmlCss);
$router->get('/course/{slug}', [HomeController::class, 'courseDetail']);
$router->get('/learn/{course}/{lesson}', [HomeController::class, 'lesson']);
$router->get('/playground', [HomeController::class, 'playground']);
$router->get('/glossary', [HomeController::class, 'glossary']);
$router->get('/about', [HomeController::class, 'about']);
$router->get('/verify', [DashboardController::class, 'verifyCertificate']);
$router->get('/api/search', [HomeController::class, 'searchApi']);
// Real execution proxy (Java/C#/Rust/PHP via Judge0 CE by default,
// Piston opt-in via server env; CSRF + allowlist
// + size/timeout/rate limits in CodeExecutionService).
$router->post('/api/execute', [ExecuteController::class, 'execute']);

// Authentication
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);

// Student Dashboard & Interactive Learning APIs
$router->get('/dashboard', [DashboardController::class, 'index']);
$router->get('/leaderboard', [DashboardController::class, 'leaderboard']);
$router->post('/dashboard/profile', [DashboardController::class, 'updateProfile']);
$router->post('/api/progress/toggle', [DashboardController::class, 'toggleProgress']);
$router->post('/api/bookmark/toggle', [DashboardController::class, 'toggleBookmark']);
$router->post('/api/notes/save', [DashboardController::class, 'saveNote']);

// Quizzes
$router->get('/quiz/{id}', [DashboardController::class, 'showQuiz']);
$router->post('/quiz/{id}', [DashboardController::class, 'submitQuiz']);

// Administration (RBAC Protected)
$router->get('/admin', [AdminController::class, 'index']);
$router->post('/admin/courses/create', [AdminController::class, 'createCourse']);
$router->post('/admin/courses/toggle', [AdminController::class, 'toggleCoursePublish']);
$router->post('/admin/lessons/create', [AdminController::class, 'createLesson']);
$router->post('/admin/users/role', [AdminController::class, 'updateUserRole']);

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (Throwable $e) {
    error_log('[Unhandled Exception] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if ($isDebug) {
        echo '<pre>' . Security::e($e->getMessage()) . '</pre>';
    } else {
        echo '<h1>500 — Internal Server Error</h1><p>Please check your database configuration or try again later.</p>';
    }
}
