# System Architecture

## Layered Structure
- **Public Entrypoint (`public/index.php`)**: Loads config (environment wins over `.env`), applies security headers/session hardening, registers routes and dispatches. The root `index.php` forwards to it for shared-hosting layouts.
- **Core (`app/core/`)**:
  - `Security.php`: output escaping (`e()`), allowlist HTML sanitizer (`sanitizeHtml()`), CSRF tokens, security headers/CSP, secure session start.
  - `Database.php`: PDO singleton with `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, emulated prepares disabled.
  - `Router.php`: GET/POST route matching with `{param}` segments and a `?route=` fallback for hosts without rewrites.
  - `View.php`: template + layout rendering, flash messages, URL/redirect helpers.
- **Controllers (`app/controllers/`)**: `HomeController`, `AuthController`, `DashboardController` (incl. leaderboard), `AdminController`.
- **Services (`app/services/`)**: `AuthService` (register/login/logout, DB-backed login rate limiting, env-gated first admin) and `GamificationService` (XP-once ledger, levels, daily goal, streaks, badges, leaderboard).
- **Models (`app/models/`)**: `CourseRepository` data access with a fallback catalog when the database is unavailable.
- **Views (`app/views/`)**: shared layout (`layouts/main.php`) and page templates (`home`, `courses`, `course_detail`, `lesson`, `playground`, `quiz`, `dashboard`, `leaderboard`, `admin`, `login`, `register`, `glossary`, `about`, `certificate_verify`, `404`).

## Sandbox Execution Model
Learner code never executes on the PHP server. Browser HTML/CSS/JS runs inside `<iframe sandbox="allow-scripts">` (srcdoc) with a `postMessage` console bridge restricted to the parent origin and source-checked on receipt, isolating the host DOM, cookies and server environment. Other languages show simulated educational output.
