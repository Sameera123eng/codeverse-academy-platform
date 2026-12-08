<?php
declare(strict_types=1);

final class AuthController
{
    public static function showLogin(): void
    {
        if (AuthService::check()) {
            View::redirect('/dashboard');
        }
        View::render('pages/login', ['title' => 'Log In — CodeVerse Academy']);
    }

    public static function login(): void
    {
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            View::flash('danger', 'Invalid security token. Please refresh and try again.');
            View::redirect('/login');
        }
        $res = AuthService::attemptLogin($_POST['email'] ?? '', $_POST['password'] ?? '');
        if (!$res['ok']) {
            View::flash('danger', $res['error']);
            View::redirect('/login');
        }
        View::flash('success', 'Welcome back to CodeVerse Academy!');
        View::redirect('/dashboard');
    }

    public static function showRegister(): void
    {
        if (AuthService::check()) {
            View::redirect('/dashboard');
        }
        View::render('pages/register', ['title' => 'Create Account — CodeVerse Academy']);
    }

    public static function register(): void
    {
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            View::flash('danger', 'Invalid security token. Please try again.');
            View::redirect('/register');
        }
        $pass = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';
        if ($pass !== $confirm) {
            View::flash('danger', 'Passwords do not match.');
            View::redirect('/register');
        }
        $res = AuthService::register($_POST['name'] ?? '', $_POST['email'] ?? '', $pass);
        if (!$res['ok']) {
            View::flash('danger', $res['error']);
            View::redirect('/register');
        }
        $msg = $res['role'] === 'admin'
            ? 'Account created! As the first user, you have been granted Administrator privileges.'
            : 'Welcome to CodeVerse Academy! Your learning profile is ready.';
        View::flash('success', $msg);
        View::redirect('/dashboard');
    }

    public static function logout(): void
    {
        // POST-only (no GET route is registered) and CSRF-protected.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            View::flash('danger', 'Invalid security token. Please use the Log Out button.');
            View::redirect('/');
        }
        AuthService::logout();
        Security::startSecureSession();
        View::flash('info', 'You have been securely logged out.');
        View::redirect('/');
    }
}
