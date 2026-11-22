# System Architecture

## Layered Structure
- **Public Entrypoint (`public/index.php`)**: Initializes session hardening, loads environment/configuration, enforces `Security::applyHeaders()`, instantiates `Database` (PDO singleton), registers routes, and dispatches requests.
- **Security & Core (`app/core/`)**:
  - `Security.php`: Output escaping (`e()`), CSRF generation & verification (`csrfToken()`, `verifyCsrf()`), password hashing, and security headers.
  - `Database.php`: Thread-safe/process-safe PDO connection with `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, and disabled emulated prepares (`ATTR_EMULATE_PREPARES => false`).
  - `Router.php`: Clean URL path matching + query fallback (`?r=...`), separating `GET` and `POST` handlers.
- **Controllers (`app/controllers/`)**: `PageController`, `AuthController`, `CourseController`, `QuizController`, `AdminController`.
- **Views (`app/views/`)**: Shared layout (`main.php`), header/footer partials, and modular page templates (`home.php`, `courses.php`, `course_detail.php`, `learn.php`, `playground.php`, `quiz.php`, `dashboard.php`, `admin.php`, `login.php`, `register.php`, `glossary.php`, `about.php`, `certificate_verify.php`, `404.php`).

## Sandbox Execution Model
Learner code never executes on the PHP server. Browser HTML/CSS/JS runs inside `<iframe sandbox="allow-scripts">` with `postMessage` console bridging, isolating the host DOM, cookies, and server environment.
