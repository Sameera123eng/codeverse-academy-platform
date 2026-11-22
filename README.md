# CodeVerse Academy — Interactive Programming & Coding Platform

A full-stack, security-hardened interactive programming education platform built with **PHP 8.2+ (PDO)**, **MySQL/MariaDB**, **HTML5**, **CSS3**, and **Vanilla ES6+ JavaScript** — designed to run cleanly on standard LAMP/XAMPP/Laragon/shared hosting environments without requiring Node.js.

## Key Features
- **Interactive Lesson Workbench & Sandboxed Code Runner:** Write and execute code safely in a client-side sandboxed `<iframe>` (`sandbox="allow-scripts"`) with console output capture, starter code reset, and educational language modes (`html`, `javascript`, `python`, `java`, `csharp`, `sql`, `rust`).
- **Course Catalog & Search:** Filter courses by programming language, difficulty level, and keyword search.
- **Student Progress, XP & Certificates:** Track lesson completions, earn XP and achievements, bookmark lessons, save personal lesson notes, and verify course completion certificates.
- **Smart Quizzes:** Multi-question assessments with instant grading, attempt history, pass/fail thresholds, and detailed explanations.
- **RBAC Admin Control Center:** Create courses, publish/draft courses, add interactive lessons, and manage user roles (`student`, `instructor`, `admin`) with server-side authorization.
- **Security Hardening:** Prepared PDO statements throughout, CSRF token validation on all mutations, `password_hash()` / `password_verify()`, strict output escaping (`Security::e()`), `HttpOnly` / `SameSite` session cookies, and sandboxed execution isolation.

## Quick Installation Guide
1. Copy the `codeverse_platform/` directory into your web server root (e.g., `htdocs/codeverse_platform` or `/var/www/html/codeverse_platform`).
2. Create a MySQL/MariaDB database (e.g., `codeverse_academy`) and import `database/schema.sql` followed by `database/seed.sql`.
3. Copy `.env.example` to `.env` (or configure environment variables / `config/config.php`) with your database credentials and `APP_BASE_URL` (e.g., `/codeverse_platform/public`).
4. Point your web server document root to `public/` (Apache `.htaccess` is included for clean routing; fallback `?r=` route is also supported).
5. Log in with the seeded demo accounts (change passwords immediately in production):
   - **Admin:** `admin@codeverse.local` / `AdminPass123!`
   - **Student:** `student@codeverse.local` / `StudentPass123!`
