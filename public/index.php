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
require_once $rootDir . '/app/models/CourseRepository.php';
require_once $rootDir . '/app/controllers/HomeController.php';
require_once $rootDir . '/app/controllers/AuthController.php';
require_once $rootDir . '/app/controllers/DashboardController.php';
require_once $rootDir . '/app/controllers/AdminController.php';

Security::applyHeaders();
Security::startSecureSession();

$router = new Router();

// Public Pages
$router->get('/', [HomeController::class, 'index']);
$router->get('/courses', [HomeController::class, 'courses']);
$router->get('/course/{slug}', [HomeController::class, 'courseDetail']);
$router->get('/learn/{course}/{lesson}', [HomeController::class, 'lesson']);
$router->get('/playground', [HomeController::class, 'playground']);
$router->get('/glossary', [HomeController::class, 'glossary']);
$router->get('/about', [HomeController::class, 'about']);
$router->get('/verify', [DashboardController::class, 'verifyCertificate']);
$router->get('/api/search', [HomeController::class, 'searchApi']);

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
